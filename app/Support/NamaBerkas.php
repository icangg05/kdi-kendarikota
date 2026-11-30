<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Nama berkas unggahan.
 *
 * - dariAsli(): semua unggahan (dokumen dan gambar): nama asli yang dirapikan + "_" + unix timestamp penuh,
 *   mis. "Laporan Keuangan 2025_1764400000.pdf" atau "Foto Kegiatan_1764400000.webp" (gambar dikompres ke WebP).
 *   $tanda menyisip penanda sebelum timestamp, mis. "HD" untuk berkas asli twibbon: "Hari Guru_HD_1764400000.png".
 * - acak(): berkas yang tidak boleh bisa ditebak lewat URL /storage/... (foto KTP pemohon PPID di disk publik).
 */
final class NamaBerkas
{
  public static function acak(?string $ekstensi): string
  {
    return Str::random(10) . ($ekstensi ? '.' . strtolower($ekstensi) : '');
  }

  /**
   * Bila $disk diberikan dan nama itu sudah ada di $folder (berkas bernama sama diunggah pada detik yang sama),
   * timestamp dinaikkan satu detik sampai namanya bebas, supaya berkas lama tidak tertimpa.
   */
  public static function dariAsli(string $namaAsli, ?string $ekstensi, ?Filesystem $disk = null, ?string $folder = null, ?string $tanda = null): string
  {
    // Hanya huruf, angka, spasi, titik, strip, garis bawah; tanpa titik/spasi di ujung (bukan berkas tersembunyi).
    $dasar = Str::of(pathinfo($namaAsli, PATHINFO_FILENAME))
      ->replaceMatches('/[^\pL\pN._ -]+/u', '')
      ->squish()
      ->limit(120, '')
      ->trim(' .')
      ->toString() ?: 'berkas';
    $dasar .= $tanda ? '_' . $tanda : '';
    $akhiran = $ekstensi ? '.' . strtolower($ekstensi) : '';
    $waktu = now()->timestamp;

    while ($disk?->exists(trim($folder . '/' . $dasar . '_' . $waktu . $akhiran, '/'))) {
      $waktu++;
    }

    return $dasar . '_' . $waktu . $akhiran;
  }
}
