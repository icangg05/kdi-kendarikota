<?php

namespace App\Models\Concerns;

use App\Support\Samaran;

/**
 * Kode samaran 6 karakter (App\Support\Samaran) pengganti ID di URL & HTML publik. Jenis kode = nama kelas model, jadi
 * ID yang sama menghasilkan kode berbeda di tiap model.
 */
trait KodeSamaran
{
  public function kodeSamaran(): string
  {
    return Samaran::kode((int) $this->getKey(), static::class);
  }

  /** Model dari kode samaran; null bila kode tidak sah / datanya tidak ada. */
  public static function dariKodeSamaran(?string $kode): ?static
  {
    $id = Samaran::id($kode, static::class);

    return $id ? static::find($id) : null;
  }

  /**
   * Dari segmen tautan: kode samaran, atau ID angka dari tautan lama (sebelum ID disamarkan). Mengembalikan
   * [model, lama]; `lama` = true berarti pemanggil sebaiknya mengalihkan (301) ke alamat berkode. 404 bila tidak ada.
   *
   * @return array{0: static, 1: bool}
   */
  public static function dariTautan(?string $nilai): array
  {
    if ($model = static::dariKodeSamaran($nilai)) {
      return [$model, false];
    }
    if ($nilai !== null && ctype_digit($nilai) && ($model = static::find((int) $nilai))) {
      return [$model, true];
    }

    abort(404);
  }

  /** Seperti dariKodeSamaran(), tetapi 404 bila tidak ditemukan. */
  public static function dariKodeSamaranAtau404(?string $kode): static
  {
    return static::dariKodeSamaran($kode) ?? abort(404);
  }
}
