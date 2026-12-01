<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Gambar dari disk public untuk tampilan situs publik.
 *
 * - ada(): nilai kolom tidak kosong DAN berkas fisiknya ada di disk (database hasil impor bisa merujuk berkas yang
 *   tidak ikut tersalin).
 * - url() / kecil(): bila tidak ada, dipakai gambar default bertema portal per jenis (public/img/default, SVG).
 * - kecil(): versi kecil (WebP) untuk tampilan ringan, dibuat sekali saat pertama diminta lalu disimpan di
 *   storage/app/public/thumb/{lebar}/…; dibuat ulang bila berkas aslinya lebih baru. Bila GD tanpa WebP atau berkas
 *   tidak terbaca, URL berkas asli yang dikembalikan.
 * - pratinjauTautan(): JPEG persegi untuk og:image (thumbnail saat tautan dibagikan), di storage/app/public/og/….
 */
final class Gambar
{
  /** Gambar default per jenis (relatif ke public/). */
  public const BAWAAN = [
    'pejabat'    => 'img/default/foto-pejabat.svg',
    'aplikasi'   => 'img/default/ikon-aplikasi.svg',
    'slider'     => 'img/default/slider.svg',
    'banner'     => 'img/default/banner.svg',
    'infografis' => 'img/default/infografis.svg',
    'twibbon'    => 'img/default/twibbon.svg',
    'sampul'     => 'img/default/sampul.svg',
    'lokasi'     => 'img/default/lokasi.svg',
    'agenda'     => 'img/default/agenda.svg',
    'pengumuman' => 'img/default/pengumuman.svg',
    'dokumen'    => 'img/default/dokumen.svg',
    'struktur'   => 'img/default/struktur.svg',
  ];

  /** @var array<string, bool> hasil cek keberadaan berkas per permintaan */
  private static array $ada = [];

  /** Nilai tidak kosong dan berkasnya benar-benar ada di disk public. */
  public static function ada(?string $path): bool
  {
    if (blank($path)) {
      return false;
    }

    return self::$ada[$path] ??= (bool) rescue(fn () => Storage::disk('public')->exists($path), false, false);
  }

  /** URL gambar default suatu jenis (lihat BAWAAN). */
  public static function bawaan(string $jenis): string
  {
    return asset(self::BAWAAN[$jenis]);
  }

  /** URL berkas asli, atau gambar default jenis itu bila kosong/tidak ada. */
  public static function url(?string $path, string $jenis): string
  {
    return self::ada($path) ? asset('storage/' . $path) : self::bawaan($jenis);
  }

  /**
   * URL versi kecil WebP (thumbnail di storage/thumb/{lebar}/, dibuat otomatis dari gambar asli saat pertama dibutuhkan
   * dan dibuat ulang bila gambar asli berubah). Bila thumbnail tidak bisa dibuat atau disimpan: URL gambar asli. Bila
   * kosong/berkas asli tidak ada: gambar default `$jenis`, atau null bila `$jenis` tidak diberikan.
   */
  public static function kecil(?string $path, int $lebar = 480, ?string $jenis = null): ?string
  {
    if (! self::ada($path)) {
      return $jenis ? self::bawaan($jenis) : null;
    }

    $disk = Storage::disk('public');
    $asli = asset('storage/' . $path);
    $target = "thumb/{$lebar}/" . preg_replace('/\.[^.\/]+$/', '', ltrim($path, '/')) . '.webp';

    try {
      if ($disk->exists($target) && $disk->lastModified($target) >= $disk->lastModified($path)) {
        return asset('storage/' . $target);
      }

      $webp = KompresGambar::keWebp($disk->get($path), $lebar, (int) config('app.upload.kompres_gambar.kualitas'));

      // Gagal dikompres, atau gagal disimpan (disk public memakai throw=false: put() hanya mengembalikan false, mis.
      // folder thumb tidak bisa ditulisi): pakai gambar asli agar gambar tetap tampil, bukan tautan thumbnail yang kosong.
      if ($webp === null || ! $disk->put($target, $webp)) {
        return $asli;
      }

      return asset('storage/' . $target);
    } catch (\Throwable $e) {
      report($e);

      return $asli;
    }
  }

  /**
   * URL gambar pratinjau tautan (og:image) dari sebuah poster: JPEG persegi 1200×1200, poster utuh di tengah dan sisa
   * kanvas diisi poster yang sama dalam versi buram. Persegi karena WhatsApp menampilkannya besar tanpa memotong poster
   * tegak; JPEG karena WebP belum terbaca di semua platform. Disimpan di storage/og/…, dibuat ulang bila poster lebih
   * baru (seperti kecil()). Gagal dibuat: URL poster asli. Null bila poster kosong/tidak ada.
   */
  public static function pratinjauTautan(?string $path): ?string
  {
    if (! self::ada($path)) {
      return null;
    }

    $disk = Storage::disk('public');
    $target = 'og/' . preg_replace('/\.[^.\/]+$/', '', ltrim($path, '/')) . '.jpg';

    try {
      if ($disk->exists($target) && $disk->lastModified($target) >= $disk->lastModified($path)) {
        return asset('storage/' . $target);
      }

      $poster = @imagecreatefromstring($disk->get($path));
      if ($poster === false || ! function_exists('imagejpeg')) {
        return asset('storage/' . $path);
      }

      $sisi = 1200;
      [$lebar, $tinggi] = [imagesx($poster), imagesy($poster)];
      $kanvas = imagecreatetruecolor($sisi, $sisi);

      // Latar buram: tengah poster diperkecil (jadi kabur) lalu diperbesar bikubik memenuhi kanvas (imagecopyresampled
      // memperbesar secara kotak-kotak), digelapkan 30%.
      $potong = min($lebar, $tinggi);
      $kabur = imagecreatetruecolor(32, 32);
      imagecopyresampled($kabur, $poster, 0, 0, intdiv($lebar - $potong, 2), intdiv($tinggi - $potong, 2), 32, 32, $potong, $potong);
      for ($i = 0; $i < 3; $i++) {
        imagefilter($kabur, IMG_FILTER_GAUSSIAN_BLUR);
      }
      imagesetinterpolation($kabur, IMG_BICUBIC);
      $latar = imagescale($kabur, $sisi, $sisi, IMG_BICUBIC);
      imagecopy($kanvas, $latar ?: $kabur, 0, 0, 0, 0, $sisi, $sisi);
      imagefilledrectangle($kanvas, 0, 0, $sisi - 1, $sisi - 1, imagecolorallocatealpha($kanvas, 0, 0, 0, 89));

      $skala = min($sisi / $lebar, $sisi / $tinggi);
      [$l, $t] = [(int) round($lebar * $skala), (int) round($tinggi * $skala)];
      imagecopyresampled($kanvas, $poster, intdiv($sisi - $l, 2), intdiv($sisi - $t, 2), 0, 0, $l, $t, $lebar, $tinggi);

      // WhatsApp tidak menampilkan gambar pratinjau yang terlalu besar (sekitar 300 KB ke atas).
      imageinterlace($kanvas, true);
      foreach ([82, 72, 62] as $kualitas) {
        ob_start();
        imagejpeg($kanvas, null, $kualitas);
        $jpeg = ob_get_clean();
        if (strlen($jpeg) < 280_000) {
          break;
        }
      }

      return $jpeg && $disk->put($target, $jpeg) ? asset('storage/' . $target) : asset('storage/' . $path);
    } catch (\Throwable $e) {
      report($e);

      return asset('storage/' . $path);
    }
  }
}
