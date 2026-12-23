<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\PengembalianDenda;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $query = Peminjaman::with(['anggota', 'buku', 'pengembalian']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                  ->orWhereHas('anggota', function ($qa) use ($search) {
                      $qa->where('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('nim_nidn', 'like', "%{$search}%");
                  })
                  ->orWhereHas('buku', function ($qb) use ($search) {
                      $qb->where('judul', 'like', "%{$search}%")
                         ->orWhere('isbn', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'Dipinjam') {
                $query->where('status_peminjaman', 'Dipinjam');
            } elseif ($request->status === 'Selesai') {
                $query->whereIn('status_peminjaman', ['Selesai', 'Sudah Dikembalikan']);
            } elseif ($request->status === 'Terlambat') {
                $query->where('status_peminjaman', 'Dipinjam')
                      ->where('tanggal_jatuh_tempo', '<', date('Y-m-d'));
            }
        }

        $peminjaman = $query->orderBy('id_peminjaman', 'desc')->get();

        $today = date('Y-m-d');
        $stats = [
            'total_transaksi' => Peminjaman::count(),
            'sedang_dipinjam' => Peminjaman::where('status_peminjaman', 'Dipinjam')->count(),
            'sudah_selesai' => Peminjaman::whereIn('status_peminjaman', ['Selesai', 'Sudah Dikembalikan'])->count(),
            'terlambat' => Peminjaman::where('status_peminjaman', 'Dipinjam')
                                     ->where('tanggal_jatuh_tempo', '<', $today)
                                     ->count(),
        ];

        $anggotaList = Anggota::where('status_aktif', 'Aktif')->orderBy('nama_lengkap')->get();
        $allAnggotaList = Anggota::orderBy('nama_lengkap')->get();
        $bukuList = Buku::where('stok_tersedia', '>', 0)->orderBy('judul')->get();
        $allBukuList = Buku::orderBy('judul')->get();

        return view('peminjaman.index', compact(
            'peminjaman',
            'stats',
            'anggotaList',
            'allAnggotaList',
            'bukuList',
            'allBukuList'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_anggota' => 'required|exists:anggota,id_anggota',
            'id_buku' => 'required|exists:buku,id_buku',
            'tanggal_pinjam' => 'required|date',
            'durasi_hari' => 'nullable|integer|min:1|max:30',
            'tanggal_jatuh_tempo' => 'nullable|date',
            'catatan' => 'nullable|string',
        ]);

        $buku = Buku::findOrFail($validated['id_buku']);

        if ($buku->stok_tersedia <= 0) {
            return redirect()->back()->with('error', 'Stok buku "' . $buku->judul . '" sedang habis! Tidak dapat meminjam.');
        }

        $tanggalPinjam = $validated['tanggal_pinjam'];
        if (!empty($validated['tanggal_jatuh_tempo'])) {
            $tanggalJatuhTempo = $validated['tanggal_jatuh_tempo'];
        } else {
            $durasi = $request->durasi_hari ?? 7;
            $tanggalJatuhTempo = date('Y-m-d', strtotime($tanggalPinjam . " +{$durasi} days"));
        }

        $nextNumber = (Peminjaman::max('id_peminjaman') ?? 0) + 1;
        $kodeTransaksi = 'TRX-PJ-' . date('Ymd') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        Peminjaman::create([
            'kode_transaksi' => $kodeTransaksi,
            'id_anggota' => $validated['id_anggota'],
            'id_buku' => $validated['id_buku'],
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
            'status_peminjaman' => 'Dipinjam',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        $buku->decrement('stok_tersedia', 1);

        return redirect()->route('peminjaman.index')
            ->with('success', "Transaksi peminjaman ({$kodeTransaksi}) berhasil dicatat dan tersinkron ke Modul Pengembalian!");
    }

    public function update(Request $request, $id)
    {
        $peminjaman = Peminjaman::findOrFail($id);

        $validated = $request->validate([
            'id_anggota' => 'required|exists:anggota,id_anggota',
            'id_buku' => 'required|exists:buku,id_buku',
            'tanggal_pinjam' => 'required|date',
            'tanggal_jatuh_tempo' => 'required|date|after_or_equal:tanggal_pinjam',
            'catatan' => 'nullable|string',
        ]);

        if ($peminjaman->id_buku != $validated['id_buku']) {
            $bukuBaru = Buku::findOrFail($validated['id_buku']);

            if ($peminjaman->status_peminjaman === 'Dipinjam') {
                if ($bukuBaru->stok_tersedia <= 0) {
                    return redirect()->back()->with('error', 'Stok buku baru "' . $bukuBaru->judul . '" sedang kosong!');
                }
                Buku::where('id_buku', $peminjaman->id_buku)->increment('stok_tersedia', 1);
                $bukuBaru->decrement('stok_tersedia', 1);
            }
        }

        $peminjaman->update([
            'id_anggota' => $validated['id_anggota'],
            'id_buku' => $validated['id_buku'],
            'tanggal_pinjam' => $validated['tanggal_pinjam'],
            'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('peminjaman.index')
            ->with('success', "Transaksi peminjaman ({$peminjaman->kode_transaksi}) berhasil diperbarui dan tersinkron ke Modul Pengembalian!");
    }

    public function destroy($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $kode = $peminjaman->kode_transaksi;

        if ($peminjaman->status_peminjaman === 'Dipinjam') {
            Buku::where('id_buku', $peminjaman->id_buku)->increment('stok_tersedia', 1);
        }

        PengembalianDenda::where('id_peminjaman', $peminjaman->id_peminjaman)->delete();

        $peminjaman->delete();

        return redirect()->route('peminjaman.index')
            ->with('success', "Transaksi peminjaman '{$kode}' berhasil dihapus dari kedua modul!");
    }
}
