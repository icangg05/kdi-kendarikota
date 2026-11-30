<?php

namespace App\Support;

use App\Models\Pengaturan;

/**
 * Batas ukuran unggahan yang diatur admin Diskominfo di /admin/pengaturan (App\Livewire\Admin\Portal\Pengaturan):
 * satu angka untuk semua unggahan gambar (panel admin, gambar di editor teks, foto KTP form permohonan PPID) dan satu
 * untuk berkas/dokumen (PDF, ZIP, RAR). Disimpan dalam MB di tabel pengaturan; belum diatur = nilai BAWAAN.
 *
 * Batas atas berkas = config('app.max_file_size'), yaitu batas unggahan sementara Livewire (config/livewire.php).
 * Menaikkannya juga perlu upload_max_filesize/post_max_size PHP (docker/php/Dockerfile).
 */
final class BatasUnggah
{
  public const GAMBAR = 'maks_unggah_gambar';
  public const BERKAS = 'maks_unggah_berkas';

  public const BAWAAN = [self::GAMBAR => 10, self::BERKAS => 200];

  public const LABEL = [
    self::GAMBAR => 'Maksimal Ukuran Unggah Gambar (MB)',
    self::BERKAS => 'Maksimal Ukuran Unggah Berkas (MB)',
  ];

  /** Gambar dikompres GD di memori (KompresGambar); gambar yang jauh lebih besar berisiko melewati memory_limit. */
  public const PLAFON_GAMBAR_MB = 50;

  public static function gambarMb(): int
  {
    return min(self::nilai(self::GAMBAR), self::PLAFON_GAMBAR_MB);
  }

  public static function berkasMb(): int
  {
    return min(self::nilai(self::BERKAS), self::plafonBerkasMb());
  }

  /** Untuk aturan validasi Laravel "max:" (kilobyte). */
  public static function gambarKb(): int
  {
    return self::gambarMb() * 1024;
  }

  public static function berkasKb(): int
  {
    return self::berkasMb() * 1024;
  }

  public static function plafonBerkasMb(): int
  {
    return intdiv((int) config('app.max_file_size'), 1024);
  }

  private static function nilai(string $slug): int
  {
    $mb = (int) Pengaturan::where('slug', $slug)->value('value');

    return $mb > 0 ? $mb : self::BAWAAN[$slug];
  }
}
