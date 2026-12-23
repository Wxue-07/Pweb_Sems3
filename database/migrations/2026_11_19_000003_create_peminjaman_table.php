<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('peminjaman')) {
            Schema::create('peminjaman', function (Blueprint $table) {
                $table->id('id_peminjaman');
                $table->string('kode_transaksi', 30)->unique();
                $table->unsignedBigInteger('id_anggota');
                $table->unsignedBigInteger('id_buku');
                $table->date('tanggal_pinjam');
                $table->date('tanggal_jatuh_tempo');
                $table->date('tanggal_kembali')->nullable();
                $table->string('status_peminjaman', 30)->default('Dipinjam');
                $table->text('catatan')->nullable();

                $table->foreign('id_anggota')->references('id_anggota')->on('anggota')->onDelete('cascade');
                $table->foreign('id_buku')->references('id_buku')->on('buku')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
