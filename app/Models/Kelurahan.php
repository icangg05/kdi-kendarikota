<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kelurahan Kota Kendari (kode Kepmendagri) dan luas wilayahnya. */
class Kelurahan extends Model
{
  protected $table = 'kelurahan';

  protected $guarded = [];

  protected function casts(): array
  {
    return ['luas_km2' => 'float'];
  }

  public function kecamatan(): BelongsTo
  {
    return $this->belongsTo(Kecamatan::class);
  }
}
