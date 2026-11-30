<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Pejabat as Model;
use Illuminate\Database\Eloquent\Builder;

/** Wali kota, wakil, dan pejabat pemerintah; diurutkan menurut urutan jabatan. Form di PejabatForm. */
class Pejabat extends HalamanDaftar
{
  protected string $labelData = 'pejabat';

  protected function query(): Builder
  {
    return Model::query()
      ->with('jabatan:id,nama', 'opd:id,nama')
      ->leftJoin('jabatan', 'pejabat.jabatan_id', '=', 'jabatan.id')
      ->select('pejabat.*');
  }

  protected function kolomCari(): array
  {
    return ['pejabat.nama', 'jabatan.nama'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('jabatan.sort')->orderBy('pejabat.id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.pejabat';
  }

  protected function judul(): string
  {
    return 'Wali kota & pejabat';
  }
}
