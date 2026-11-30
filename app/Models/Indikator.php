<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Model;

/**
 * Indikator "Kota Kendari dalam Angka" di beranda (kelola di /admin/indikator). `nilai` teks apa adanya ("86,36"),
 * `satuan` opsional ("%"), `periode` dan `sumber` wajib supaya angka resmi selalu jelas tahun dan asalnya.
 *
 * `urutan` selalu 1..N tanpa celah atau ganda (lihat Concerns\Berurutan).
 */
class Indikator extends Model
{
  use Berurutan;

  protected $table = 'indikator';

  protected $guarded = [];

  protected function casts(): array
  {
    return ['urutan' => 'integer'];
  }
}
