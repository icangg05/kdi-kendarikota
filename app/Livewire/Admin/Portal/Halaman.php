<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Halaman as Model;
use Illuminate\Database\Eloquent\Builder;

/** Halaman profil tetap (Sejarah, Visi Misi): hanya isinya yang diubah, tidak bisa ditambah atau dihapus. */
class Halaman extends HalamanDaftar
{
  protected string $labelData = 'halaman';

  protected bool $bolehHapus = false;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'isi'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.halaman';
  }

  protected function judul(): string
  {
    return 'Sejarah & visi misi';
  }
}
