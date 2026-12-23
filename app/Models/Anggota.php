<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;

    protected $table = 'anggota';
    protected $primaryKey = 'id_anggota';
    public $timestamps = false;

    protected $fillable = [
        'nomor_anggota',
        'nomor_induk',
        'nama',
        'nama_lengkap',
        'role',
        'jenis_anggota',
        'kontak',
        'nim_nidn',
        'program_studi',
        'email',
        'nomor_telepon',
        'alamat',
        'status_aktif',
        'tanggal_bergabung',
    ];

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class, 'id_anggota', 'id_anggota');
    }
}
