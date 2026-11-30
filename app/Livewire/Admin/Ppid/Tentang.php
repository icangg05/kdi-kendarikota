<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\PPID;
use Illuminate\Database\Eloquent\Builder;

/** Halaman "Tentang PPID" (profil, visi misi, struktur, ...): tetap, hanya isinya yang diubah. Khusus admin PPID. */
class Tentang extends HalamanDaftar
{
  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  protected string $labelData = 'halaman';

  protected bool $bolehHapus = false;

  protected function query(): Builder
  {
    return PPID::query();
  }

  protected function kolomCari(): array
  {
    return ['label', 'konten'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ppid.tentang';
  }

  protected function judul(): string
  {
    return 'Tentang PPID';
  }
}
