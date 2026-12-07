<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Medali Kota Kendari per cabang olahraga; jumlahnya = medali Kendari di klasemen (App\Support\Porprov::sinkronkanKendari). */
class PorprovMedaliCabor extends Model
{
  protected $table   = 'porprov_medali_cabor';
  protected $guarded = [''];

  const CREATED_AT = null;

  protected $casts = [
    'urutan'     => 'integer',
    'emas'       => 'integer',
    'perak'      => 'integer',
    'perunggu'   => 'integer',
    'updated_at' => 'datetime',
  ];
}
