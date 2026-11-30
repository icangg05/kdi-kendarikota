<?php

namespace App\Support;

use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Kompres gambar upload ke WebP (diadaptasi dari kdi-kominfo/app/Support/KompresGambar.php).
 * Pengaturan di config('app.upload.kompres_gambar'). Dipakai upload panel admin (App\Livewire\Admin\Concerns\SimpanBerkas),
 * gambar di editor teks admin, dan foto KTP form permohonan PPID.
 *
 * Hanya JPEG/PNG/WebP yang dikonversi. PDF, GIF, dan berkas lain disimpan apa adanya. Bila PHP di server
 * tidak punya GD dengan WebP, atau hasil WebP malah lebih besar, berkas asli yang disimpan (tidak pernah gagal).
 */
final class KompresGambar
{
  private const MIME = ['image/jpeg', 'image/png', 'image/webp'];

  /**
   * Simpan upload sebagai WebP terkompres di $direktori. Null bila berkasnya bukan gambar yang bisa dikompres,
   * kompres dimatikan, atau GD tanpa WebP; pemanggil lalu menyimpan berkas aslinya.
   */
  public static function simpanWebp(TemporaryUploadedFile $file, Filesystem $disk, ?string $direktori, ?string $visibility = null, ?string $nama = null): ?string
  {
    $atur = config('app.upload.kompres_gambar');

    if (! $atur['aktif'] || ! self::didukung() || ! in_array($file->getMimeType(), self::MIME, true)) {
      return null;
    }

    $asli = $file->get();
    $webp = self::keWebp($asli, $atur['lebar_maks'], $atur['kualitas']);

    // Gambar yang sudah hemat bisa malah membengkak setelah di-encode ulang.
    if ($webp === null || strlen($webp) >= strlen($asli)) {
      return null;
    }

    $path = trim($direktori . '/' . ($nama ?? NamaBerkas::dariAsli($file->getClientOriginalName(), 'webp', $disk, $direktori)), '/');
    $disk->put($path, $webp, $visibility ? ['visibility' => $visibility] : []);

    return $path;
  }

  /** GD di server mampu menulis WebP? (Docker lokal: lihat docker/php/Dockerfile.) */
  public static function didukung(): bool
  {
    return function_exists('imagewebp') && function_exists('imagecreatefromstring');
  }

  /** Null kalau GD tidak bisa membaca datanya (rusak, GIF animasi, format tanpa dukungan, dsb.). */
  public static function keWebp(string $data, int $lebarMaks, int $kualitas): ?string
  {
    if (! self::didukung()) {
      return null;
    }

    $info = @getimagesizefromstring($data);
    $gambar = $info === false ? false : @imagecreatefromstring($data);

    if ($gambar === false) {
      return null;
    }

    imagepalettetotruecolor($gambar);

    if ($info[2] === IMAGETYPE_JPEG) {
      $gambar = self::luruskan($gambar, $data);
    }

    if (imagesx($gambar) > $lebarMaks) {
      $gambar = self::perkecil($gambar, $lebarMaks);
    }

    imagealphablending($gambar, false);
    imagesavealpha($gambar, true);
    ob_start();
    imagewebp($gambar, null, $kualitas);

    return ob_get_clean() ?: null;
  }

  // Bukan imagescale(): pada PNG berpalet (setelah imagepalettetotruecolor) ia membuang alfa, sehingga bagian
  // transparan, mis. lubang bingkai twibbon, menjadi hitam. Disalin ke kanvas yang transparan sejak awal.
  private static function perkecil(GdImage $gambar, int $lebar): GdImage
  {
    $tinggi = max(1, (int) round(imagesy($gambar) * $lebar / imagesx($gambar)));
    $baru = imagecreatetruecolor($lebar, $tinggi);
    imagealphablending($baru, false);
    imagesavealpha($baru, true);
    imagefilledrectangle($baru, 0, 0, $lebar - 1, $tinggi - 1, imagecolorallocatealpha($baru, 0, 0, 0, 127));
    imagecopyresampled($baru, $gambar, 0, 0, 0, 0, $lebar, $tinggi, imagesx($gambar), imagesy($gambar));

    return $baru;
  }

  // Foto ponsel disimpan miring dengan tag EXIF Orientation. WebP tidak membawa
  // EXIF itu, jadi pikselnya harus diputar dulu atau hasilnya tampil miring.
  private static function luruskan(GdImage $gambar, string $data): GdImage
  {
    if (! function_exists('exif_read_data')) {
      return $gambar;
    }

    $aliran = fopen('php://memory', 'r+');
    fwrite($aliran, $data);
    rewind($aliran);
    $exif = @exif_read_data($aliran) ?: [];
    fclose($aliran);

    // Orientasi cermin (2, 4, 5, 7) diabaikan, hampir tidak pernah keluar dari kamera.
    return match ($exif['Orientation'] ?? 1) {
      3 => imagerotate($gambar, 180, 0),
      6 => imagerotate($gambar, -90, 0),
      8 => imagerotate($gambar, 90, 0),
      default => $gambar,
    };
  }
}
