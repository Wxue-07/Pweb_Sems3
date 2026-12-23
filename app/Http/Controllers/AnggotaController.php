<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $query = Anggota::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nomor_anggota', 'like', "%{$search}%")
                  ->orWhere('nim_nidn', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('program_studi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenis_anggota')) {
            $query->where('jenis_anggota', $request->jenis_anggota);
        }

        if ($request->filled('status_aktif')) {
            $query->where('status_aktif', $request->status_aktif);
        }

        $anggota = $query->orderBy('id_anggota', 'desc')->get();

        $stats = [
            'total_anggota' => Anggota::count(),
            'total_aktif' => Anggota::where('status_aktif', 'Aktif')->count(),
            'total_mahasiswa' => Anggota::where('jenis_anggota', 'Mahasiswa')->count(),
            'total_dosen_staff' => Anggota::whereIn('jenis_anggota', ['Dosen', 'Staff'])->count(),
        ];

        return view('anggota.index', compact('anggota', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'jenis_anggota' => 'required|string|max:30',
            'nim_nidn' => 'nullable|string|max:30|unique:anggota,nim_nidn',
            'program_studi' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:100',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
            'status_aktif' => 'nullable|string|max:30',
        ], [
            'nim_nidn.unique' => 'NIM / NIDN ini sudah terdaftar sebagai anggota.',
        ]);

        $prefix = ($request->jenis_anggota === 'Dosen') ? 'DSN' : (($request->jenis_anggota === 'Staff') ? 'STF' : 'MHS');
        $nextNumber = (Anggota::max('id_anggota') ?? 0) + 1;
        $nomorFallback = $prefix . '-' . date('Y') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        $validated['nomor_anggota'] = !empty($validated['nim_nidn']) ? $validated['nim_nidn'] : $nomorFallback;
        $validated['status_aktif'] = $request->status_aktif ?? 'Aktif';
        $validated['tanggal_bergabung'] = date('Y-m-d');

        if (Schema::hasColumn('anggota', 'nomor_induk')) {
            $validated['nomor_induk'] = substr($validated['nim_nidn'] ?: $validated['nomor_anggota'], 0, 20);
        }
        if (Schema::hasColumn('anggota', 'nama')) {
            $validated['nama'] = $validated['nama_lengkap'];
        }
        if (Schema::hasColumn('anggota', 'role')) {
            $validated['role'] = ($validated['jenis_anggota'] === 'Staff') ? 'Petugas' : $validated['jenis_anggota'];
        }
        if (Schema::hasColumn('anggota', 'kontak')) {
            $validated['kontak'] = substr($validated['nomor_telepon'] ?? '', 0, 15);
        }

        $anggota = Anggota::create($validated);

        return redirect()->route('anggota.index')
            ->with('success', 'Data anggota "' . $anggota->nama_lengkap . '" berhasil didaftarkan!');
    }

    public function update(Request $request, $id)
    {
        $anggota = Anggota::findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'jenis_anggota' => 'required|string|max:30',
            'nim_nidn' => 'nullable|string|max:30|unique:anggota,nim_nidn,' . $id . ',id_anggota',
            'program_studi' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:100',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
            'status_aktif' => 'required|string|max:30',
        ], [
            'nim_nidn.unique' => 'NIM / NIDN ini sudah digunakan oleh anggota lain.',
        ]);

        if (!empty($validated['nim_nidn'])) {
            $validated['nomor_anggota'] = $validated['nim_nidn'];
        }

        if (Schema::hasColumn('anggota', 'nomor_induk')) {
            $validated['nomor_induk'] = substr($validated['nim_nidn'] ?: $anggota->nomor_anggota, 0, 20);
        }
        if (Schema::hasColumn('anggota', 'nama')) {
            $validated['nama'] = $validated['nama_lengkap'];
        }
        if (Schema::hasColumn('anggota', 'role')) {
            $validated['role'] = ($validated['jenis_anggota'] === 'Staff') ? 'Petugas' : $validated['jenis_anggota'];
        }
        if (Schema::hasColumn('anggota', 'kontak')) {
            $validated['kontak'] = substr($validated['nomor_telepon'] ?? '', 0, 15);
        }

        $anggota->update($validated);

        return redirect()->route('anggota.index')
            ->with('success', 'Data anggota "' . $anggota->nama_lengkap . '" berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $anggota = Anggota::findOrFail($id);

        $pinjamAktif = DB::table('peminjaman')
            ->where('id_anggota', $id)
            ->where('status_peminjaman', 'Dipinjam')
            ->exists();

        if ($pinjamAktif) {
            return redirect()->back()
                ->with('error', 'Anggota tidak dapat dihapus karena masih memiliki peminjaman buku yang sedang aktif!');
        }

        $nama = $anggota->nama_lengkap;
        $anggota->delete();

        return redirect()->route('anggota.index')
            ->with('success', "Data anggota '{$nama}' berhasil dihapus dari sistem!");
    }
}
