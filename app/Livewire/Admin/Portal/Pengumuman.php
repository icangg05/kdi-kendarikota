<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Pengumuman as Model;
use Illuminate\Database\Eloquent\Builder;

/** Daftar pengumuman. Buat/ubah di halaman form PengumumanForm (deskripsi memakai editor teks). */
class Pengumuman extends HalamanDaftar
{
  protected string $labelData = 'pengumuman';

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'deskripsi', 'sumber'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'sumber' => 'sumber', 'tanggal' => 'tanggal'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.pengumuman';
  }
}
