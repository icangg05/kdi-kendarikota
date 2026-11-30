<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PorprovJadwal extends Model
{
  protected $table   = 'porprov_jadwal';
  protected $guarded = [''];

  public $timestamps = false;

  protected $casts = [
    'tanggal' => 'date:Y-m-d',
  ];
}
