<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Pesan validasi ukuran berkas dalam MB ("tidak boleh lebih dari 1 MB", bukan "1024 kilobyte").
 *
 * Aturan Laravel (max:1024, min, size, between, gt/gte/lt/lte) tetap dihitung dalam kilobyte; replacer ini hanya
 * mengubah angka di pesannya bila yang divalidasi berkas. Satuan "MB" tertulis di lang/id/validation.php.
 * Untuk teks, angka, dan daftar, pesan diganti persis seperti bawaan Laravel. Didaftarkan di AppServiceProvider.
 */
final class PesanUkuranBerkas
{
  /** Aturan ukuran => placeholder berisi kilobyte, urut sesuai parameter aturannya. */
  private const ATURAN = [
    'max' => [':max'],
    'min' => [':min'],
    'size' => [':size'],
    'between' => [':min', ':max'],
    'gt' => [':value'],
    'gte' => [':value'],
    'lt' => [':value'],
    'lte' => [':value'],
  ];

  public static function daftarkan(): void
  {
    foreach (self::ATURAN as $aturan => $placeholder) {
      Validator::replacer($aturan, function (string $pesan, string $atribut, string $rule, array $param, $validator) use ($aturan, $placeholder) {
        $data = $validator->getData();

        if (! Arr::get($data, $atribut) instanceof File) {
          // Bukan berkas: pakai penggantian bawaan Laravel (replaceMax, replaceBetween, dst.).
          return (fn () => $this->{'replace' . ucfirst($aturan)}($pesan, $atribut, $rule, $param))->call($validator);
        }

        // gt/gte/lt/lte bisa membandingkan dengan berkas lain (mis. gt:lampiran), bukan angka kilobyte.
        $kb = array_map(function ($p) use ($data) {
          $lain = is_numeric($p) ? null : Arr::get($data, $p);

          return $lain instanceof File ? $lain->getSize() / 1024 : $p;
        }, $param);

        return str_replace($placeholder, array_map(self::mb(...), $kb), $pesan);
      });
    }
  }

  /** Kilobyte ke angka MB berformat Indonesia: 1024 → "1", 1536 → "1,5", 512 → "0,5", 307200 → "300". */
  public static function mb(int|float|string $kb): string
  {
    if (! is_numeric($kb)) {
      return (string) $kb;
    }

    return rtrim(rtrim(number_format($kb / 1024, 2, ',', '.'), '0'), ',');
  }
}
