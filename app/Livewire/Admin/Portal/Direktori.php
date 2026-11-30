<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\GeserUrutan;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Direktori as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Direktori (rumah sakit, sekolah, wisata, ...). Daftar kategorinya tetap: tidak bisa ditambah atau dihapus dari admin.
 * Nama, deskripsi, dan lokasi tiap kategori dikelola di DirektoriUbah. Urutannya diatur dengan seret-lepas dan menjadi
 * urutan menu Direktori di portal.
 */
class Direktori extends HalamanDaftar
{
  use GeserUrutan;

  protected string $labelData = 'direktori';

  protected bool $bolehHapus = false;

  protected function query(): Builder
  {
    return Model::query()->withCount('lokasi');
  }

  protected function kolomCari(): array
  {
    return ['nama', 'deskripsi'];
  }

  protected function kolomUrut(): array
  {
    return ['urutan' => 'urutan', 'nama' => 'nama', 'deskripsi' => 'deskripsi', 'jumlah' => 'lokasi_count'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('urutan')->orderBy('id');
  }

  protected function dataTampilan(): array
  {
    return ['bisaGeser' => $this->bisaGeser()];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.direktori';
  }

  /** Alamat halaman direktori di portal (/direktori/{slug}); tidak berubah walau namanya diganti. */
  public static function slugUnik(string $nama, ?int $kecuali = null): string
  {
    $dasar = Str::slug($nama) ?: 'direktori';
    $slug = $dasar;

    for ($i = 2; Model::where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
      $slug = "{$dasar}-{$i}";
    }

    return $slug;
  }
}
