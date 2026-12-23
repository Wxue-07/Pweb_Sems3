<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Pengadaan;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PengadaanController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'pengadaan');

        $queryPengadaan = Pengadaan::with(['supplier', 'buku']);
        if ($request->filled('search') && $tab === 'pengadaan') {
            $search = $request->search;
            $queryPengadaan->where(function ($q) use ($search) {
                $q->where('kode_pengadaan', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn ($qs) => $qs->where('nama_supplier', 'like', "%{$search}%"))
                  ->orWhereHas('buku', fn ($qb) => $qb->where('judul', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
            });
        }
        $pengadaan = $queryPengadaan->orderBy('id_pengadaan', 'desc')->get();

        $querySupplier = Supplier::query();
        if ($request->filled('search') && $tab === 'supplier') {
            $search = $request->search;
            $querySupplier->where(function ($q) use ($search) {
                $q->where('nama_supplier', 'like', "%{$search}%")
                  ->orWhere('kode_supplier', 'like', "%{$search}%")
                  ->orWhere('kontak_person', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        $suppliers = $querySupplier->orderBy('id_supplier', 'desc')->get();

        $allSuppliers = Supplier::orderBy('nama_supplier')->get();
        $bukuList = Buku::orderBy('judul')->get();

        $stats = [
            'total_pengadaan' => Pengadaan::count(),
            'total_buku_masuk' => (int) Pengadaan::sum('jumlah_masuk'),
            'total_supplier' => Supplier::count(),
            'total_anggaran' => (float) Pengadaan::sum('total_biaya'),
        ];

        return view('pengadaan.index', compact('pengadaan', 'suppliers', 'allSuppliers', 'stats', 'bukuList', 'tab'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_supplier' => 'required|exists:supplier,id_supplier',
            'id_buku' => 'required|exists:buku,id_buku',
            'tanggal_pengadaan' => 'required|date',
            'jumlah_masuk' => 'required|integer|min:1',
            'harga_satuan' => 'required|numeric|min:0',
            'sumber_dana' => 'required|string',
            'keterangan' => 'nullable|string',
        ]);

        $totalBiaya = $validated['jumlah_masuk'] * $validated['harga_satuan'];
        $nextNumber = (Pengadaan::max('id_pengadaan') ?? 0) + 1;
        $kodePengadaan = 'PO-' . date('Ymd') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        Pengadaan::create([
            'kode_pengadaan' => $kodePengadaan,
            'id_supplier' => $validated['id_supplier'],
            'id_buku' => $validated['id_buku'],
            'tanggal_pengadaan' => $validated['tanggal_pengadaan'],
            'jumlah_masuk' => $validated['jumlah_masuk'],
            'harga_satuan' => $validated['harga_satuan'],
            'total_biaya' => $totalBiaya,
            'sumber_dana' => $validated['sumber_dana'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        Buku::where('id_buku', $validated['id_buku'])->increment('stok_tersedia', $validated['jumlah_masuk']);

        return redirect()->route('pengadaan.index', ['tab' => 'pengadaan'])
            ->with('success', "Transaksi pengadaan ({$kodePengadaan}) berhasil dicatat! Stok buku bertambah +{$validated['jumlah_masuk']}.");
    }

    public function update(Request $request, $id)
    {
        $pengadaan = Pengadaan::findOrFail($id);

        $validated = $request->validate([
            'id_supplier' => 'required|exists:supplier,id_supplier',
            'tanggal_pengadaan' => 'required|date',
            'jumlah_masuk' => 'required|integer|min:1',
            'harga_satuan' => 'required|numeric|min:0',
            'sumber_dana' => 'required|string',
            'keterangan' => 'nullable|string',
        ]);

        $selisihStok = $validated['jumlah_masuk'] - $pengadaan->jumlah_masuk;
        $totalBiaya = $validated['jumlah_masuk'] * $validated['harga_satuan'];

        $pengadaan->update([
            'id_supplier' => $validated['id_supplier'],
            'tanggal_pengadaan' => $validated['tanggal_pengadaan'],
            'jumlah_masuk' => $validated['jumlah_masuk'],
            'harga_satuan' => $validated['harga_satuan'],
            'total_biaya' => $totalBiaya,
            'sumber_dana' => $validated['sumber_dana'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        if ($selisihStok != 0) {
            $buku = Buku::find($pengadaan->id_buku);
            if ($buku) {
                $buku->stok_tersedia = max(0, $buku->stok_tersedia + $selisihStok);
                $buku->save();
            }
        }

        return redirect()->route('pengadaan.index', ['tab' => 'pengadaan'])
            ->with('success', "Data pengadaan {$pengadaan->kode_pengadaan} berhasil direvisi!");
    }

    public function destroy($id)
    {
        $pengadaan = Pengadaan::findOrFail($id);
        $kode = $pengadaan->kode_pengadaan;
        $jumlahMasuk = $pengadaan->jumlah_masuk;

        $buku = Buku::find($pengadaan->id_buku);
        if ($buku) {
            $buku->stok_tersedia = max(0, $buku->stok_tersedia - $jumlahMasuk);
            $buku->save();
        }

        $pengadaan->delete();

        return redirect()->route('pengadaan.index', ['tab' => 'pengadaan'])
            ->with('success', "Transaksi pengadaan '{$kode}' berhasil dibatalkan dan stok disesuaikan.");
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'nama_supplier' => 'required|string|max:100',
            'kontak_person' => 'nullable|string|max:100',
            'telepon' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'alamat' => 'nullable|string',
        ]);

        $nextNumber = (Supplier::max('id_supplier') ?? 0) + 1;
        $validated['kode_supplier'] = 'SUP-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        $supplier = Supplier::create($validated);

        return redirect()->route('pengadaan.index', ['tab' => 'supplier'])
            ->with('success', 'Supplier baru "' . $supplier->nama_supplier . '" berhasil didaftarkan!');
    }

    public function updateSupplier(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'nama_supplier' => 'required|string|max:100',
            'kontak_person' => 'nullable|string|max:100',
            'telepon' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'alamat' => 'nullable|string',
        ]);

        $supplier->update($validated);

        return redirect()->route('pengadaan.index', ['tab' => 'supplier'])
            ->with('success', 'Data supplier "' . $supplier->nama_supplier . '" berhasil diperbarui!');
    }

    public function destroySupplier($id)
    {
        $supplier = Supplier::findOrFail($id);

        $adaPengadaan = Pengadaan::where('id_supplier', $id)->exists();
        if ($adaPengadaan) {
            return redirect()->route('pengadaan.index', ['tab' => 'supplier'])
                ->with('error', 'Supplier "' . $supplier->nama_supplier . '" tidak dapat dihapus karena memiliki riwayat transaksi pengadaan!');
        }

        $nama = $supplier->nama_supplier;
        $supplier->delete();

        return redirect()->route('pengadaan.index', ['tab' => 'supplier'])
            ->with('success', "Data supplier '{$nama}' berhasil dihapus!");
    }
}
