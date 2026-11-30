<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PorprovKontingen extends Model
{
  protected $table   = 'porprov_kontingen';
  protected $guarded = [''];

  // Berbeda dari model lain: updated_at sengaja dipakai sebagai waktu
  // "Diperbarui" di web, jadi terisi otomatis setiap admin menyimpan angka.
  const CREATED_AT = null;

  protected $casts = [
    'emas'       => 'integer',
    'perak'      => 'integer',
    'perunggu'   => 'integer',
    'updated_at' => 'datetime',
  ];
}
