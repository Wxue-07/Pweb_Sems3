<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengadaan_buku')) {
            Schema::create('pengadaan_buku', function (Blueprint $table) {
                $table->id('id_pengadaan');
                $table->string('kode_pengadaan', 30)->unique();
                $table->unsignedBigInteger('id_supplier');
                $table->unsignedBigInteger('id_buku');
                $table->date('tanggal_pengadaan');
                $table->integer('jumlah_masuk')->default(1);
                $table->decimal('harga_satuan', 12, 2)->default(0);
                $table->decimal('total_biaya', 12, 2)->default(0);
                $table->string('sumber_dana', 50)->default('Kas Perpustakaan');
                $table->text('keterangan')->nullable();

                $table->foreign('id_supplier')->references('id_supplier')->on('supplier')->onDelete('cascade');
                $table->foreign('id_buku')->references('id_buku')->on('buku')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengadaan_buku');
    }
};
