<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kecamatan Kota Kendari (kode Kepmendagri) dan luas wilayahnya, untuk peta beranda & /profil/demografi. */
class Kecamatan extends Model
{
  protected $table = 'kecamatan';

  protected $guarded = [];

  protected function casts(): array
  {
    return ['luas_km2' => 'float'];
  }

  public function kelurahan(): HasMany
  {
    return $this->hasMany(Kelurahan::class)->orderBy('nama');
  }
}
