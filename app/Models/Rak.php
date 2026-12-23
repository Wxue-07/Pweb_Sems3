<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rak extends Model
{
    use HasFactory;

    protected $table = 'rak_buku';
    protected $primaryKey = 'id_rak';
    public $timestamps = false;

    protected $fillable = [
        'kode_rak',
        'nama_rak',
        'kategori_buku',
        'kapasitas_maksimal',
        'keterangan',
    ];

    public function buku()
    {
        return $this->hasMany(Buku::class, 'id_rak', 'id_rak');
    }
}
