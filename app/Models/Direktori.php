<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori direktori (rumah sakit, pendidikan, wisata, ...). `urutan` 1..N (Concerns\Berurutan) diatur admin dengan
 * seret-lepas dan menentukan urutan menu Direktori di portal (navbar, beranda, pil halaman Direktori).
 */
class Direktori extends Model
{
  use Berurutan;

  protected $table = 'direktori';
  protected $guarded = [''];

  public $timestamps = false;

  protected $casts = [
    'urutan' => 'integer',
  ];

  public function lokasi(): HasMany
  {
    return $this->hasMany(Lokasi::class);
  }
}
