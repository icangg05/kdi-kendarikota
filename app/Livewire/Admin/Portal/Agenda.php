<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Agenda as Model;
use Illuminate\Database\Eloquent\Builder;

/** Daftar agenda. Tambah/ubah di halaman form AgendaForm (deskripsi memakai editor teks). */
class Agenda extends HalamanDaftar
{
  protected string $labelData = 'agenda';

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['nama', 'deskripsi', 'lokasi', 'tanggal'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'nama', 'deskripsi' => 'deskripsi', 'tanggal' => 'tanggal', 'lokasi' => 'lokasi'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.agenda';
  }
}
