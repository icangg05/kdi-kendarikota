<?php

namespace App\Support;

use Illuminate\Database\Migrations\Migrator;

/**
 * Penanda "database baru diimpor, migrasi belum dijalankan". Dipasang impor database di panel admin
 * (App\Livewire\Admin\Portal\Cadangan) bila masih ada migrasi tertunda. Selama penanda ada, semua halaman diarahkan ke
 * /impor-berhasil (App\Http\Middleware\TahanSetelahImpor) supaya tidak tampil galat tabel/kolom yang belum ada. Penanda
 * dihapus otomatis setelah `php artisan migrate` selesai tanpa sisa migrasi tertunda (listener di AppServiceProvider).
 *
 * Berupa berkas (bukan baris database) supaya pengecekannya di setiap request tanpa kueri.
 */
final class PenandaImpor
{
  public static function path(): string
  {
    return storage_path('app/impor-database.json');
  }

  public static function ada(): bool
  {
    return is_file(self::path());
  }

  /** @return array{berkas?:string, database?:string, pernyataan?:int, cadangan?:string, tertunda?:int, akun?:bool, waktu?:string} */
  public static function baca(): array
  {
    $isi = self::ada() ? json_decode((string) file_get_contents(self::path()), true) : null;

    return is_array($isi) ? $isi : [];
  }

  public static function pasang(array $info): void
  {
    file_put_contents(self::path(), json_encode($info + ['waktu' => now()->toIso8601String()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  }

  public static function hapus(): void
  {
    if (self::ada()) {
      @unlink(self::path());
    }
  }

  /** @return list<string> nama migrasi yang belum tercatat di tabel `migrations` (satu kueri). */
  public static function migrasiTertunda(): array
  {
    /** @var Migrator $migrator */
    $migrator = app('migrator');
    $berkas = array_keys($migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths())));

    if (! $migrator->repositoryExists()) {
      return $berkas;
    }

    return array_values(array_diff($berkas, $migrator->getRepository()->getRan()));
  }
}
