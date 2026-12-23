<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\PengembalianDenda;
use Illuminate\Http\Request;

class PengembalianController extends Controller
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
                  })
                  ->orWhereHas('pengembalian', function ($qp) use ($search) {
                      $qp->where('kode_pengembalian', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'Dipinjam') {
                $query->where('status_peminjaman', 'Dipinjam');
            } elseif ($request->status === 'Dikembalikan') {
                $query->whereIn('status_peminjaman', ['Selesai', 'Sudah Dikembalikan']);
            } elseif ($request->status === 'Belum_Lunas') {
                $query->whereHas('pengembalian', fn ($qp) => $qp->where('status_pembayaran', 'Belum Lunas'));
            } elseif ($request->status === 'Lunas') {
                $query->whereHas('pengembalian', fn ($qp) => $qp->where('status_pembayaran', 'Lunas'));
            } elseif ($request->status === 'Bebas_Denda') {
                $query->whereHas('pengembalian', fn ($qp) => $qp->where('status_pembayaran', 'Bebas Denda'));
            }
        }

        $transaksiList = $query->orderBy('id_peminjaman', 'desc')->get();

        $stats = [
            'total_transaksi' => Peminjaman::count(),
            'menunggu_kembali' => Peminjaman::where('status_peminjaman', 'Dipinjam')->count(),
            'sudah_kembali' => Peminjaman::whereIn('status_peminjaman', ['Selesai', 'Sudah Dikembalikan'])->count(),
            'denda_tertunggak' => (float) PengembalianDenda::where('status_pembayaran', 'Belum Lunas')->sum('total_denda'),
            'denda_lunas' => (float) PengembalianDenda::where('status_pembayaran', 'Lunas')->sum('total_denda'),
        ];

        $peminjamanAktif = Peminjaman::with(['anggota', 'buku'])
            ->where('status_peminjaman', 'Dipinjam')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get();

        return view('pengembalian.index', compact('transaksiList', 'stats', 'peminjamanAktif'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_peminjaman' => 'required|exists:peminjaman,id_peminjaman',
            'tanggal_dikembalikan' => 'required|date',
            'kondisi_buku' => 'required|string',
            'status_bayar_langsung' => 'nullable|string',
            'catatan' => 'nullable|string',
        ]);

        $peminjaman = Peminjaman::findOrFail($validated['id_peminjaman']);

        if (in_array($peminjaman->status_peminjaman, ['Selesai', 'Sudah Dikembalikan'])) {
            return redirect()->back()->with('error', "Transaksi {$peminjaman->kode_transaksi} sudah pernah disetujui pengembaliannya!");
        }

        $tglJatuhTempo = strtotime($peminjaman->tanggal_jatuh_tempo);
        $tglKembali = strtotime($validated['tanggal_dikembalikan']);
        $hariTerlambat = 0;
        $dendaKeterlambatan = 0;

        if ($tglKembali > $tglJatuhTempo) {
            $hariTerlambat = (int) ceil(($tglKembali - $tglJatuhTempo) / 86400);
            $dendaKeterlambatan = $hariTerlambat * 1000;
        }

        $daftarDendaKondisi = [
            'Baik' => 0,
            'Rusak Ringan' => 15000,
            'Rusak Berat' => 35000,
            'Hilang' => 75000,
        ];
        $dendaKerusakan = $daftarDendaKondisi[$validated['kondisi_buku']] ?? 0;
        $totalDenda = $dendaKeterlambatan + $dendaKerusakan;

        if ($totalDenda <= 0) {
            $statusPembayaran = 'Bebas Denda';
            $tglBayar = null;
        } elseif ($request->status_bayar_langsung === 'lunas') {
            $statusPembayaran = 'Lunas';
            $tglBayar = $validated['tanggal_dikembalikan'];
        } else {
            $statusPembayaran = 'Belum Lunas';
            $tglBayar = null;
        }

        $kodePengembalian = 'TRX-KB-' . date('Ymd') . '-' . str_pad($peminjaman->id_peminjaman, 3, '0', STR_PAD_LEFT);

        PengembalianDenda::updateOrCreate(
            ['id_peminjaman' => $peminjaman->id_peminjaman],
            [
                'kode_pengembalian' => $kodePengembalian,
                'tanggal_dikembalikan' => $validated['tanggal_dikembalikan'],
                'kondisi_buku' => $validated['kondisi_buku'],
                'keterlambatan_hari' => $hariTerlambat,
                'denda_keterlambatan' => $dendaKeterlambatan,
                'denda_kerusakan' => $dendaKerusakan,
                'total_denda' => $totalDenda,
                'status_pembayaran' => $statusPembayaran,
                'tanggal_pembayaran' => $tglBayar,
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        $peminjaman->status_peminjaman = 'Sudah Dikembalikan';
        $peminjaman->tanggal_kembali = $validated['tanggal_dikembalikan'];
        $peminjaman->save();

        if ($validated['kondisi_buku'] !== 'Hilang') {
            Buku::where('id_buku', $peminjaman->id_buku)->increment('stok_tersedia', 1);
        }

        $msgDenda = $totalDenda > 0
            ? ' Total denda: Rp ' . number_format($totalDenda, 0, ',', '.') . " ({$statusPembayaran})."
            : ' Bebas denda.';

        return redirect()->route('pengembalian.index')
            ->with('success', "Pengembalian transaksi '{$peminjaman->kode_transaksi}' berhasil disetujui!" . $msgDenda);
    }

    public function bayarDenda(Request $request, $id)
    {
        $pengembalian = PengembalianDenda::findOrFail($id);

        $pengembalian->status_pembayaran = 'Lunas';
        $pengembalian->tanggal_pembayaran = date('Y-m-d');
        if ($request->filled('catatan_bayar')) {
            $pengembalian->catatan = ($pengembalian->catatan ? $pengembalian->catatan . ' | ' : '') . '[Lunas]: ' . $request->catatan_bayar;
        }
        $pengembalian->save();

        return redirect()->route('pengembalian.index')
            ->with('success', 'Denda sebesar Rp ' . number_format($pengembalian->total_denda, 0, ',', '.') . " pada {$pengembalian->kode_pengembalian} berhasil dilunasi!");
    }

    public function destroy($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $pengembalian = PengembalianDenda::where('id_peminjaman', $peminjaman->id_peminjaman)->first();

        $peminjaman->status_peminjaman = 'Dipinjam';
        $peminjaman->tanggal_kembali = null;
        $peminjaman->save();

        if ($pengembalian) {
            if ($pengembalian->kondisi_buku !== 'Hilang') {
                $buku = Buku::find($peminjaman->id_buku);
                if ($buku && $buku->stok_tersedia > 0) {
                    $buku->decrement('stok_tersedia', 1);
                }
            }
            $pengembalian->delete();
        }

        return redirect()->route('pengembalian.index')
            ->with('success', "Persetujuan pengembalian '{$peminjaman->kode_transaksi}' berhasil dibatalkan dan status kembali menjadi 'Dipinjam'!");
    }
}
