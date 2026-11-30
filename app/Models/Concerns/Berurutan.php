<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Kolom `urutan` yang selalu 1..N tanpa celah atau ganda (Kota dalam angka, Aplikasi, Direktori). tempatkan() menaruh data di
 * posisi yang dipilih (isian urutan di form atau seret-lepas di tabel) dan menggeser yang lain; menghapus data
 * merapikan urutan sisanya.
 */
trait Berurutan
{
  public static function bootBerurutan(): void
  {
    static::deleted(fn () => static::rapikanUrutan());
  }

  /** Scope: urutkan menurut urutan tampil, mis. Direktori::menurutUrutan()->withCount('lokasi')->get(). */
  public function scopeMenurutUrutan(Builder $query): void
  {
    $query->orderBy('urutan')->orderBy('id');
  }

  /** Semua data menurut urutan tampil. */
  public static function terurut(): Collection
  {
    return static::menurutUrutan()->get();
  }

  /** Posisi data (1 = paling atas) di urutan sekarang. */
  public static function posisi(Model $data): int
  {
    return static::where(fn ($q) => $q->where('urutan', '<', $data->urutan)
      ->orWhere(fn ($q) => $q->where('urutan', $data->urutan)->where('id', '<', $data->id)))
      ->count() + 1;
  }

  /**
   * Taruh $data (sudah tersimpan) di posisi $posisi dan nomori ulang semuanya 1..N. Data yang sudah ada di posisi itu
   * ikut bergeser: turun bila $data baru atau naik dari bawah, naik bila $data pindah ke bawah.
   */
  public static function tempatkan(Model $data, int $posisi): void
  {
    DB::transaction(function () use ($data, $posisi) {
      $daftar = static::whereKeyNot($data->getKey())->orderBy('urutan')->orderBy('id')->lockForUpdate()->get();
      $daftar->splice(max(0, min($posisi - 1, $daftar->count())), 0, [$data]);
      static::nomori($daftar);
    });
  }

  /** Nomori ulang 1..N menurut urutan sekarang (setelah ada yang dihapus). */
  public static function rapikanUrutan(): void
  {
    static::nomori(static::terurut());
  }

  private static function nomori(Collection $daftar): void
  {
    foreach ($daftar->values() as $i => $item) {
      if ($item->urutan !== $i + 1) {
        $item->forceFill(['urutan' => $i + 1])->saveQuietly();
      }
    }
  }
}
