<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Rak;
use Illuminate\Http\Request;

class RakController extends Controller
{
    public function index(Request $request)
    {
        $query = Rak::withCount('buku');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_rak', 'like', "%{$search}%")
                  ->orWhere('nama_rak', 'like', "%{$search}%")
                  ->orWhere('kategori_buku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori_buku', $request->kategori);
        }

        $rakList = $query->orderBy('kode_rak', 'asc')->get();

        $stats = [
            'total_rak' => Rak::count(),
            'total_kapasitas' => (int) Rak::sum('kapasitas_maksimal'),
            'total_kategori' => Rak::distinct('kategori_buku')->count('kategori_buku'),
            'total_buku' => Buku::count(),
        ];

        $kategoriList = Rak::distinct()->pluck('kategori_buku')->filter()->values();

        return view('rak.index', compact('rakList', 'stats', 'kategoriList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_rak' => 'required|string|max:100',
            'kategori_buku' => 'required|string|max:100',
            'kapasitas_maksimal' => 'required|integer|min:1',
            'kode_rak' => 'nullable|string|max:30|unique:rak_buku,kode_rak',
            'keterangan' => 'nullable|string',
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'kategori_buku.required' => 'Kategori buku wajib diisi.',
            'kapasitas_maksimal.required' => 'Kapasitas maksimal wajib diisi.',
            'kode_rak.unique' => 'Kode rak ini sudah digunakan.',
        ]);

        if (empty($validated['kode_rak'])) {
            $nextNumber = (Rak::max('id_rak') ?? 0) + 1;
            $validated['kode_rak'] = 'RAK-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        }

        $rak = Rak::create($validated);

        return redirect()->route('rak.index')
            ->with('success', "Rak buku '{$rak->nama_rak}' ({$rak->kode_rak}) berhasil ditambahkan!");
    }

    public function update(Request $request, $id)
    {
        $rak = Rak::findOrFail($id);

        $validated = $request->validate([
            'nama_rak' => 'required|string|max:100',
            'kategori_buku' => 'required|string|max:100',
            'kapasitas_maksimal' => 'required|integer|min:1',
            'kode_rak' => 'required|string|max:30|unique:rak_buku,kode_rak,' . $id . ',id_rak',
            'keterangan' => 'nullable|string',
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'kode_rak.required' => 'Kode rak wajib diisi.',
            'kode_rak.unique' => 'Kode rak ini sudah digunakan oleh rak lain.',
        ]);

        $rak->update($validated);

        Buku::where('id_rak', $rak->id_rak)->update([
            'kategori_rak' => "{$rak->nama_rak} ({$rak->kode_rak})",
        ]);

        return redirect()->route('rak.index')
            ->with('success', "Data rak '{$rak->nama_rak}' berhasil diperbarui!");
    }

    public function destroy($id)
    {
        $rak = Rak::findOrFail($id);
        $nama = $rak->nama_rak;
        $kode = $rak->kode_rak;

        $adaBuku = Buku::where('id_rak', $id)
            ->orWhere(function ($q) use ($kode, $nama) {
                $q->whereNull('id_rak')
                  ->where(function ($sub) use ($kode, $nama) {
                      $sub->where('kategori_rak', 'like', "%{$kode}%")
                          ->orWhere('kategori_rak', 'like', "%{$nama}%");
                  });
            })
            ->exists();

        if ($adaBuku) {
            return redirect()->back()
                ->with('error', "Rak '{$nama}' tidak dapat dihapus karena masih menampung koleksi buku di katalog!");
        }

        $rak->delete();

        return redirect()->route('rak.index')
            ->with('success', "Data rak '{$nama}' ({$kode}) berhasil dihapus!");
    }
}
