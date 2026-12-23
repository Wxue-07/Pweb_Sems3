<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BukuController extends Controller
{
    public function index(Request $request)
    {
        $query = Buku::with('rak');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('isbn', 'like', "%{$search}%")
                  ->orWhere('penulis', 'like', "%{$search}%")
                  ->orWhere('penerbit', 'like', "%{$search}%")
                  ->orWhere('kategori_rak', 'like', "%{$search}%")
                  ->orWhereHas('rak', function ($qr) use ($search) {
                      $qr->where('nama_rak', 'like', "%{$search}%")
                         ->orWhere('kode_rak', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('id_rak')) {
            $rakId = $request->id_rak;
            $rakTerpilih = Rak::find($rakId);
            $query->where(function ($q) use ($rakId, $rakTerpilih) {
                $q->where('id_rak', $rakId);
                if ($rakTerpilih) {
                    $q->orWhere(function ($sub) use ($rakTerpilih) {
                        $sub->whereNull('id_rak')
                            ->where(function ($k) use ($rakTerpilih) {
                                $k->where('kategori_rak', 'like', "%{$rakTerpilih->kode_rak}%")
                                  ->orWhere('kategori_rak', 'like', "%{$rakTerpilih->nama_rak}%");
                            });
                    });
                }
            });
        }

        if ($request->filled('status_stok')) {
            if ($request->status_stok === 'tersedia') {
                $query->where('stok_tersedia', '>', 2);
            } elseif ($request->status_stok === 'kritis') {
                $query->where('stok_tersedia', '>', 0)->where('stok_tersedia', '<=', 2);
            } elseif ($request->status_stok === 'habis') {
                $query->where('stok_tersedia', '<=', 0);
            }
        }

        $buku = $query->orderBy('id_buku', 'desc')->get();
        $rakList = Rak::orderBy('kode_rak')->get();

        $stats = [
            'total_judul' => Buku::count(),
            'total_stok' => (int) Buku::sum('stok_tersedia'),
            'total_rak' => $rakList->count(),
            'stok_kritis' => Buku::where('stok_tersedia', '<=', 2)->count(),
        ];

        return view('katalog-buku', compact('buku', 'stats', 'rakList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'isbn' => 'nullable|string|max:20',
            'judul' => 'required|string|max:200',
            'penulis' => 'nullable|string|max:100',
            'penerbit' => 'nullable|string|max:100',
            'id_rak' => 'nullable|exists:rak_buku,id_rak',
            'kategori_rak' => 'nullable|string|max:150',
            'sinopsis' => 'nullable|string',
            'stok_tersedia' => 'required|integer|min:0',
        ]);

        if (!empty($validated['id_rak'])) {
            $rak = Rak::find($validated['id_rak']);
            if ($rak) {
                $validated['kategori_rak'] = "{$rak->nama_rak} ({$rak->kode_rak})";
            }
        }

        $buku = Buku::create($validated);

        return redirect()->route('katalog.buku')
            ->with('success', 'Buku baru "' . $buku->judul . '" berhasil ditambahkan ke katalog!');
    }

    public function update(Request $request, $id)
    {
        $buku = Buku::findOrFail($id);

        $validated = $request->validate([
            'isbn' => 'nullable|string|max:20',
            'judul' => 'required|string|max:200',
            'penulis' => 'nullable|string|max:100',
            'penerbit' => 'nullable|string|max:100',
            'id_rak' => 'nullable|exists:rak_buku,id_rak',
            'kategori_rak' => 'nullable|string|max:150',
            'sinopsis' => 'nullable|string',
            'stok_tersedia' => 'required|integer|min:0',
        ]);

        if (!empty($validated['id_rak'])) {
            $rak = Rak::find($validated['id_rak']);
            if ($rak) {
                $validated['kategori_rak'] = "{$rak->nama_rak} ({$rak->kode_rak})";
            }
        } else {
            $validated['id_rak'] = null;
            if (!array_key_exists('kategori_rak', $validated)) {
                $validated['kategori_rak'] = null;
            }
        }

        $buku->update($validated);

        return redirect()->route('katalog.buku')
            ->with('success', 'Data buku "' . $buku->judul . '" berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $buku = Buku::findOrFail($id);

        $adaPeminjaman = DB::table('peminjaman')->where('id_buku', $id)->exists();
        if ($adaPeminjaman) {
            return redirect()->back()
                ->with('error', 'Buku ini tidak dapat dihapus karena masih tercatat dalam riwayat transaksi peminjaman!');
        }

        $judul = $buku->judul;
        $buku->delete();

        return redirect()->route('katalog.buku')
            ->with('success', "Buku '{$judul}' berhasil dihapus dari katalog!");
    }
}
