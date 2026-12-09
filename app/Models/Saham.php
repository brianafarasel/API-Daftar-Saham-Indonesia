<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Saham extends Model
{
    protected $table = 'saham';
    protected $primaryKey = 'kode';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'tahun_pencatatan'   => 'integer',
        'jumlah_saham'       => 'integer',
        'harga_terakhir'     => 'float',
        'kapitalisasi_pasar' => 'integer',
    ];
}
