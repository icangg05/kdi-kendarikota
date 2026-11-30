<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Kode samaran 6 karakter (huruf & angka) pengganti ID database di URL & HTML publik, mis. /ppid/ipkd/show/k3Xq9B.
 *
 * Dapat dibalik tanpa tabel tambahan: ID (maks. 2^34 ≈ 17 miliar) diacak dengan jaringan Feistel 4 putaran yang kuncinya
 * dari config/samaran.php (kunci tetap, bukan APP_KEY: kode selalu sama di lokal & server dan tidak ikut berubah bila
 * APP_KEY diganti), lalu ditulis dalam base62 sepanjang 6 karakter. Hasilnya tidak berurutan (ID 5 dan 6 tidak
 * bertetangga), tidak bisa ditebak dari ID, dan berbeda per `$jenis` (ID 5 dokumen IPKD ≠ ID 5 twibbon).
 *
 *   Samaran::kode(5, 'ipkd')        // "k3Xq9B"
 *   Samaran::id('k3Xq9B', 'ipkd')   // 5; null bila kode tidak sah
 */
final class Samaran
{
  public const PANJANG = 6;

  /** Pola rute untuk kode (dipakai ->where()). */
  public const POLA = '[0-9A-Za-z]{6}';

  private const ABJAD = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

  /** Bit per separuh blok Feistel: blok 34 bit < 62^6, jadi selalu muat 6 karakter. */
  private const BIT = 17;

  private const PUTARAN = 4;

  public static function kode(int $id, string $jenis = ''): string
  {
    if ($id < 1 || $id >= 1 << (2 * self::BIT)) {
      throw new InvalidArgumentException("ID $id di luar jangkauan kode samaran.");
    }

    $masker = (1 << self::BIT) - 1;
    [$kiri, $kanan] = [$id >> self::BIT, $id & $masker];
    for ($i = 0; $i < self::PUTARAN; $i++) {
      [$kiri, $kanan] = [$kanan, $kiri ^ self::acak($kanan, $i, $jenis)];
    }

    $n = ($kiri << self::BIT) | $kanan;
    $hasil = '';
    for ($i = 0; $i < self::PANJANG; $i++) {
      $hasil = self::ABJAD[$n % 62] . $hasil;
      $n = intdiv($n, 62);
    }

    return $hasil;
  }

  /** ID dari kode; null bila bentuknya salah atau bukan hasil kode() untuk `$jenis` ini. */
  public static function id(?string $kode, string $jenis = ''): ?int
  {
    if ($kode === null || ! preg_match('/^' . self::POLA . '$/', $kode)) {
      return null;
    }

    $n = 0;
    foreach (str_split($kode) as $huruf) {
      $n = $n * 62 + strpos(self::ABJAD, $huruf);
    }
    if ($n >= 1 << (2 * self::BIT)) {
      return null;
    }

    $masker = (1 << self::BIT) - 1;
    [$kiri, $kanan] = [$n >> self::BIT, $n & $masker];
    for ($i = self::PUTARAN - 1; $i >= 0; $i--) {
      [$kiri, $kanan] = [$kanan ^ self::acak($kiri, $i, $jenis), $kiri];
    }

    $id = ($kiri << self::BIT) | $kanan;

    return $id >= 1 ? $id : null;
  }

  private static function acak(int $separuh, int $putaran, string $jenis): int
  {
    static $kunci = null;
    $kunci ??= hash('sha256', 'samaran|' . (config('samaran.kunci') ?: throw new InvalidArgumentException('config/samaran.php: kunci kosong.')), true);

    return unpack('N', hash_hmac('sha256', "$jenis|$putaran|$separuh", $kunci, true))[1] & ((1 << self::BIT) - 1);
  }
}
