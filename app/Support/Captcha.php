<?php

namespace App\Support;

use App\Livewire\FormKontak;
use App\Livewire\Pages\FormKeberatan;
use App\Livewire\Pages\FormPermohonan;

/**
 * Captcha gambar yang seluruhnya dibuat di server: kode acak disimpan di session (per form) dan hanya dikirim ke browser
 * sebagai gambar PNG berderau (GET /captcha/{jenis}), tidak pernah sebagai teks di HTML, snapshot Livewire, atau JS.
 * Kode sekali pakai: diganti setiap kali dicocokkan.
 */
final class Captcha
{
  /** Tanpa karakter yang mudah tertukar saat diputar/dibengkokkan (I/J/1/7, O/0, S/5, Z/2). */
  public const KARAKTER = 'ABCDEFGHKLMNPQRTUVWXY34689';
  public const PANJANG = 5;

  /** Slug di URL gambar → komponen form pemilik kode. */
  public const JENIS = [
    'permohonan' => FormPermohonan::class,
    'keberatan'  => FormKeberatan::class,
    'kontak'     => FormKontak::class,
  ];

  /** Ukuran gambar (piksel tampilan); digambar 2× agar tajam di layar rapat. */
  public const LEBAR = 192;
  public const TINGGI = 56;

  public static function kunci(string $kelas): string
  {
    return 'captcha.' . $kelas;
  }

  public static function buat(string $kelas): string
  {
    $kode = '';
    for ($i = 0; $i < self::PANJANG; $i++) {
      $kode .= self::KARAKTER[random_int(0, strlen(self::KARAKTER) - 1)];
    }
    session()->put(self::kunci($kelas), $kode);

    return $kode;
  }

  public static function kode(string $kelas): string
  {
    return session(self::kunci($kelas)) ?? self::buat($kelas);
  }

  /** Cocokkan isian (tidak peka huruf besar/kecil), lalu ganti kodenya. */
  public static function cocok(string $kelas, string $isian): bool
  {
    $cocok = hash_equals(strtoupper(self::kode($kelas)), strtoupper(trim($isian)));
    self::buat($kelas);

    return $cocok;
  }

  public static function url(string $kelas, int $versi): string
  {
    return route('captcha', ['jenis' => array_search($kelas, self::JENIS, true), 'v' => $versi]);
  }

  /** PNG berisi kode: huruf diputar & digeser acak, garis & titik derau, lalu dibengkokkan bergelombang. */
  public static function png(string $kode): string
  {
    $s = 2;
    $w = self::LEBAR * $s;
    $h = self::TINGGI * $s;
    $font = resource_path('fonts/captcha/exo-2-bold.ttf');

    $kanvas = imagecreatetruecolor($w, $h);
    imagealphablending($kanvas, true);
    $warna = fn (string $hex, int $alfa = 0) => imagecolorallocatealpha($kanvas, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $alfa);
    $latar = $warna('#ECE8DF');
    imagefilledrectangle($kanvas, 0, 0, $w, $h, $latar);
    $tinta = ['#14161B', '#173454', '#1A5590'];

    // Derau latar: titik & lengkung samar.
    for ($i = 0; $i < 260; $i++) {
      imagefilledellipse($kanvas, random_int(0, $w), random_int(0, $h), random_int(2, 5), random_int(2, 5), $warna($tinta[random_int(0, 2)], random_int(80, 110)));
    }
    imagesetthickness($kanvas, 2 * $s);
    for ($i = 0; $i < 4; $i++) {
      imagearc($kanvas, random_int(0, $w), random_int(0, $h), random_int($w / 2, $w * 2), random_int($h, $h * 3), random_int(0, 360), random_int(0, 360), $warna($tinta[random_int(0, 2)], random_int(70, 100)));
    }

    // Huruf: diputar & digeser acak, dipusatkan dari kotak glifnya agar tidak terpotong tepi gambar.
    $jarak = ($w - 20 * $s) / strlen($kode);
    foreach (str_split($kode) as $i => $huruf) {
      $ukuran = (int) (random_int(18, 21) * $s * self::TINGGI / 48);
      $sudut = random_int(-20, 20);
      $kotak = imagettfbbox($ukuran, $sudut, $font, $huruf);
      $xs = [$kotak[0], $kotak[2], $kotak[4], $kotak[6]];
      $ys = [$kotak[1], $kotak[3], $kotak[5], $kotak[7]];
      $x = (int) (10 * $s + $i * $jarak + ($jarak - (max($xs) - min($xs))) / 2 - min($xs) + random_int(-3, 3) * $s);
      $y = (int) (($h - (max($ys) - min($ys))) / 2 - min($ys) + random_int(-3, 3) * $s);
      imagettftext($kanvas, $ukuran, $sudut, $x, $y, $warna($tinta[random_int(0, 2)]), $font, $huruf);
    }

    // Garis pengganggu yang memotong huruf.
    imagesetthickness($kanvas, (int) (1.5 * $s));
    for ($n = 0; $n < 2; $n++) {
      $fase = random_int(0, 628) / 100;
      $tinggi = random_int(10, 14) * $s;
      $tengah = random_int((int) ($h * 0.35), (int) ($h * 0.65));
      $sebelum = null;
      for ($x = 0; $x <= $w; $x += 4) {
        $titik = [$x, (int) ($tengah + sin($x / ($w / 5) + $fase) * $tinggi)];
        if ($sebelum) {
          imageline($kanvas, $sebelum[0], $sebelum[1], $titik[0], $titik[1], $warna($tinta[0], 30));
        }
        $sebelum = $titik;
      }
    }

    // Bengkokkan per kolom (gelombang vertikal).
    $hasil = imagecreatetruecolor($w, $h);
    imagefilledrectangle($hasil, 0, 0, $w, $h, imagecolorallocate($hasil, 0xEC, 0xE8, 0xDF));
    $amp = random_int(2, 3) * $s;
    $periode = random_int(55, 80) * $s;
    $fase = random_int(0, 628) / 100;
    for ($x = 0; $x < $w; $x++) {
      imagecopy($hasil, $kanvas, $x, (int) (sin($x / $periode * 2 * M_PI + $fase) * $amp), $x, 0, 1, $h);
    }
    imagedestroy($kanvas);

    ob_start();
    imagepng($hasil, null, 6);
    imagedestroy($hasil);

    return (string) ob_get_clean();
  }
}
