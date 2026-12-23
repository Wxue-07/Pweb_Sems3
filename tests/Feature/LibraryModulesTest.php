<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\PengembalianDenda;
use App\Models\Rak;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_dan_tombol_modal_valid(): void
    {
        $rak = Rak::create([
            'kode_rak' => 'RAK-A1',
            'nama_rak' => 'Rak Komputer',
            'kategori_buku' => 'Teknologi',
            'kapasitas_maksimal' => 50,
            'keterangan' => 'Rak utama',
        ]);

        $buku = Buku::create([
            'isbn' => '978-602-0001',
            'judul' => "Buku Uji 'Petik' & \"Kutip\"",
            'penulis' => 'Penulis Uji',
            'penerbit' => 'Penerbit Kampus',
            'id_rak' => $rak->id_rak,
            'kategori_rak' => 'Rak Komputer (RAK-A1)',
            'sinopsis' => 'Sinopsis uji',
            'stok_tersedia' => 5,
        ]);

        $anggota = Anggota::create([
            'nomor_anggota' => 'MHS-2026-001',
            'nama_lengkap' => 'Anggota Uji',
            'jenis_anggota' => 'Mahasiswa',
            'nim_nidn' => '2531001',
            'program_studi' => 'Sistem Informasi',
            'email' => 'uji@uib.ac.id',
            'nomor_telepon' => '08123456789',
            'status_aktif' => 'Aktif',
        ]);

        $supplier = Supplier::create([
            'kode_supplier' => 'SUP-001',
            'nama_supplier' => 'Penerbit Mitra',
            'kontak_person' => 'PIC Mitra',
            'telepon' => '0812000111',
            'email' => 'mitra@example.com',
        ]);

        Pengadaan::create([
            'kode_pengadaan' => 'PO-20261218-001',
            'id_supplier' => $supplier->id_supplier,
            'id_buku' => $buku->id_buku,
            'tanggal_pengadaan' => '2026-12-18',
            'jumlah_masuk' => 3,
            'harga_satuan' => 50000,
            'total_biaya' => 150000,
            'sumber_dana' => 'Kas Perpustakaan',
        ]);

        $peminjamanAktif = Peminjaman::create([
            'kode_transaksi' => 'TRX-PJ-20261218-001',
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_pinjam' => '2026-12-10',
            'tanggal_jatuh_tempo' => '2026-12-15',
            'status_peminjaman' => 'Dipinjam',
        ]);

        $peminjamanSelesai = Peminjaman::create([
            'kode_transaksi' => 'TRX-PJ-20261218-002',
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_pinjam' => '2026-12-01',
            'tanggal_jatuh_tempo' => '2026-12-05',
            'tanggal_kembali' => '2026-12-07',
            'status_peminjaman' => 'Sudah Dikembalikan',
        ]);

        PengembalianDenda::create([
            'kode_pengembalian' => 'TRX-KB-20261218-002',
            'id_peminjaman' => $peminjamanSelesai->id_peminjaman,
            'tanggal_dikembalikan' => '2026-12-07',
            'kondisi_buku' => 'Baik',
            'keterlambatan_hari' => 2,
            'denda_keterlambatan' => 2000,
            'denda_kerusakan' => 0,
            'total_denda' => 2000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        $sharedJs = file_get_contents(public_path('js/perpustakaan.js'));
        $routes = [
            '/',
            '/login',
            '/register',
            '/katalog-buku',
            '/rak',
            '/anggota',
            '/peminjaman',
            '/pengembalian',
            '/pengadaan?tab=pengadaan',
            '/pengadaan?tab=supplier',
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $html = $response->getContent();

            preg_match_all('/onclick="([a-zA-Z0-9_]+)\(/', $html, $onclickMatches);
            foreach (array_unique($onclickMatches[1]) as $fnName) {
                $definedInHtml = str_contains($html, "function {$fnName}(");
                $definedInSharedJs = str_contains($sharedJs, "function {$fnName}(");
                $this->assertTrue(
                    $definedInHtml || $definedInSharedJs,
                    "Fungsi JS '{$fnName}' dipanggil pada {$url} tetapi tidak ditemukan definisinya."
                );
            }

            preg_match_all('/(?:openModal|closeModal)\(\'([^\']+)\'\)/', $html, $modalMatches);
            foreach (array_unique($modalMatches[1]) as $modalId) {
                $this->assertStringContainsString(
                    "id=\"{$modalId}\"",
                    $html,
                    "Modal '{$modalId}' dipanggil di {$url} tetapi elemennya tidak ada."
                );
            }
        }
    }

    public function test_auth_register_login_logout(): void
    {
        $this->post('/register', [
            'name' => 'Petugas Baru',
            'email' => 'petugas@uib.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/katalog-buku');

        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'petugas@uib.ac.id',
            'password' => 'rahasia123',
        ])->assertRedirect('/katalog-buku');

        $this->assertAuthenticated();
    }

    public function test_crud_rak_buku_tanpa_duplikat_kode_setelah_hapus(): void
    {
        $this->post('/rak', [
            'nama_rak' => 'Rak Pertama',
            'kategori_buku' => 'Komputer',
            'kapasitas_maksimal' => 40,
        ])->assertRedirect('/rak');

        $this->post('/rak', [
            'nama_rak' => 'Rak Kedua',
            'kategori_buku' => 'Sistem Informasi',
            'kapasitas_maksimal' => 30,
        ])->assertRedirect('/rak');

        $rak1 = Rak::where('nama_rak', 'Rak Pertama')->firstOrFail();
        $this->put("/rak/{$rak1->id_rak}", [
            'kode_rak' => $rak1->kode_rak,
            'nama_rak' => 'Rak Pertama Edit',
            'kategori_buku' => 'Komputer',
            'kapasitas_maksimal' => 60,
        ])->assertRedirect('/rak');

        $this->delete("/rak/{$rak1->id_rak}")->assertRedirect('/rak');

        $this->post('/rak', [
            'nama_rak' => 'Rak Ketiga',
            'kategori_buku' => 'Jaringan',
            'kapasitas_maksimal' => 25,
        ])->assertRedirect('/rak');

        $this->assertDatabaseHas('rak_buku', ['nama_rak' => 'Rak Ketiga', 'kode_rak' => 'RAK-003']);
    }

    public function test_sinkronisasi_rak_buku_dan_katalog_buku(): void
    {
        $this->post('/rak', [
            'kode_rak' => 'RAK-Z1',
            'nama_rak' => 'Rak Pemrograman Web',
            'kategori_buku' => 'IT',
            'kapasitas_maksimal' => 40,
        ])->assertRedirect('/rak');

        $rak = Rak::where('kode_rak', 'RAK-Z1')->firstOrFail();

        $this->get('/katalog-buku')->assertSee('RAK-Z1 - Rak Pemrograman Web');

        $this->post('/buku', [
            'isbn' => '978-000-111',
            'judul' => 'Belajar Laravel',
            'id_rak' => $rak->id_rak,
            'stok_tersedia' => 3,
        ])->assertRedirect('/katalog-buku');

        $this->assertDatabaseHas('buku', [
            'judul' => 'Belajar Laravel',
            'id_rak' => $rak->id_rak,
            'kategori_rak' => 'Rak Pemrograman Web (RAK-Z1)',
        ]);

        $this->put("/rak/{$rak->id_rak}", [
            'kode_rak' => 'RAK-Z2',
            'nama_rak' => 'Rak Web & Mobile',
            'kategori_buku' => 'IT',
            'kapasitas_maksimal' => 40,
        ])->assertRedirect('/rak');

        $this->assertDatabaseHas('buku', [
            'judul' => 'Belajar Laravel',
            'kategori_rak' => 'Rak Web & Mobile (RAK-Z2)',
        ]);
        $this->get('/katalog-buku')->assertSee('Rak Web &amp; Mobile (RAK-Z2)', false);
        $this->get('/rak')->assertSee('Terisi: 1 Judul');
    }

    public function test_crud_katalog_anggota_peminjaman_pengembalian_sync_dan_pengadaan(): void
    {
        $this->post('/buku', [
            'isbn' => '978-111-222',
            'judul' => 'Pemrograman Web Laravel',
            'penulis' => 'Tim Dosen',
            'penerbit' => 'UIB Press',
            'kategori_rak' => 'Rak Komputer',
            'stok_tersedia' => 4,
        ])->assertRedirect('/katalog-buku');

        $buku = Buku::firstOrFail();
        $this->put("/buku/{$buku->id_buku}", [
            'isbn' => '978-111-222',
            'judul' => 'Pemrograman Web Laravel Revisi',
            'penulis' => 'Tim Dosen',
            'penerbit' => 'UIB Press',
            'kategori_rak' => 'Rak Komputer',
            'stok_tersedia' => 4,
        ])->assertRedirect('/katalog-buku');

        $this->post('/anggota', [
            'nama_lengkap' => 'Mahasiswa Pertama',
            'jenis_anggota' => 'Mahasiswa',
            'nim_nidn' => '2531111',
            'program_studi' => 'Sistem Informasi',
            'email' => 'mhs1@uib.ac.id',
            'nomor_telepon' => '0811111111',
            'status_aktif' => 'Aktif',
        ])->assertRedirect('/anggota');

        $anggota = Anggota::firstOrFail();
        $this->assertEquals('2531111', $anggota->nomor_anggota);

        $this->put("/anggota/{$anggota->id_anggota}", [
            'nama_lengkap' => 'Mahasiswa Pertama',
            'jenis_anggota' => 'Mahasiswa',
            'nim_nidn' => '2531222',
            'program_studi' => 'Sistem Informasi',
            'email' => 'mhs1@uib.ac.id',
            'nomor_telepon' => '0811111111',
            'status_aktif' => 'Aktif',
        ])->assertRedirect('/anggota');

        $anggota->refresh();
        $this->assertEquals('2531222', $anggota->nomor_anggota);

        $this->post('/peminjaman', [
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_pinjam' => '2026-12-01',
            'tanggal_jatuh_tempo' => '2026-12-08',
            'catatan' => 'Pinjam pertama',
        ])->assertRedirect('/peminjaman');

        $buku->refresh();
        $this->assertEquals(3, $buku->stok_tersedia);

        $pinjam = Peminjaman::firstOrFail();
        $this->get('/pengembalian')->assertSee($pinjam->kode_transaksi);

        $this->put("/peminjaman/{$pinjam->id_peminjaman}", [
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_pinjam' => '2026-12-02',
            'tanggal_jatuh_tempo' => '2026-12-10',
            'catatan' => 'Waktu diperbarui',
        ])->assertRedirect('/peminjaman');

        $this->get('/pengembalian')->assertSee('10/12/2026');

        $this->post('/pengembalian', [
            'id_peminjaman' => $pinjam->id_peminjaman,
            'tanggal_dikembalikan' => '2026-12-12',
            'kondisi_buku' => 'Rusak Ringan',
            'catatan' => 'Sampul terlipat',
        ])->assertRedirect('/pengembalian');

        $buku->refresh();
        $pinjam->refresh();
        $denda = PengembalianDenda::where('id_peminjaman', $pinjam->id_peminjaman)->firstOrFail();

        $this->assertEquals(4, $buku->stok_tersedia);
        $this->assertEquals('Sudah Dikembalikan', $pinjam->status_peminjaman);
        $this->assertEquals(17000, (int) $denda->total_denda);
        $this->assertEquals('Belum Lunas', $denda->status_pembayaran);

        $this->put("/pengembalian/{$denda->id_pengembalian}/bayar-denda", [
            'catatan_bayar' => 'Tunai',
        ])->assertRedirect('/pengembalian');

        $denda->refresh();
        $this->assertEquals('Lunas', $denda->status_pembayaran);
        $this->get('/peminjaman')->assertSee('Lunas');

        $this->delete("/pengembalian/{$pinjam->id_peminjaman}")->assertRedirect('/pengembalian');
        $pinjam->refresh();
        $buku->refresh();
        $this->assertEquals('Dipinjam', $pinjam->status_peminjaman);
        $this->assertEquals(3, $buku->stok_tersedia);

        $this->delete("/peminjaman/{$pinjam->id_peminjaman}")->assertRedirect('/peminjaman');
        $buku->refresh();
        $this->assertEquals(4, $buku->stok_tersedia);

        $this->post('/supplier', [
            'nama_supplier' => 'PT Pustaka Kampus',
            'kontak_person' => 'Andi',
            'telepon' => '081999888',
            'email' => 'andi@pustaka.id',
        ])->assertRedirect('/pengadaan?tab=supplier');

        $supplier = Supplier::firstOrFail();
        $this->post('/pengadaan', [
            'id_supplier' => $supplier->id_supplier,
            'id_buku' => $buku->id_buku,
            'tanggal_pengadaan' => '2026-12-18',
            'jumlah_masuk' => 6,
            'harga_satuan' => 50000,
            'sumber_dana' => 'Kas Perpustakaan',
        ])->assertRedirect('/pengadaan?tab=pengadaan');

        $buku->refresh();
        $this->assertEquals(10, $buku->stok_tersedia);

        $po = Pengadaan::firstOrFail();
        $this->put("/pengadaan/{$po->id_pengadaan}", [
            'id_supplier' => $supplier->id_supplier,
            'tanggal_pengadaan' => '2026-12-18',
            'jumlah_masuk' => 4,
            'harga_satuan' => 50000,
            'sumber_dana' => 'Kas Perpustakaan',
        ])->assertRedirect('/pengadaan?tab=pengadaan');

        $buku->refresh();
        $this->assertEquals(8, $buku->stok_tersedia);

        $this->delete("/pengadaan/{$po->id_pengadaan}")->assertRedirect('/pengadaan?tab=pengadaan');
        $buku->refresh();
        $this->assertEquals(4, $buku->stok_tersedia);

        $this->delete("/supplier/{$supplier->id_supplier}")->assertRedirect('/pengadaan?tab=supplier');
        $this->assertDatabaseCount('supplier', 0);
    }
}
