<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\KategoriOPD;
use Illuminate\Database\Eloquent\Builder;

/** Kategori perangkat daerah (Dinas, Badan, Kecamatan, ...). OPD di tiap kategori dikelola di OpdUbah. */
class Opd extends HalamanDaftar
{
  protected string $labelData = 'kategori';

  public string $nama = '';

  protected function query(): Builder
  {
    return KategoriOPD::query()->withCount('opd');
  }

  protected function kolomCari(): array
  {
    return ['nama'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'nama', 'jumlah' => 'opd_count'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.opd';
  }

  protected function judul(): string
  {
    return 'Perangkat daerah';
  }

  public function tambah(): void
  {
    $this->reset('nama');
    $this->bukaForm();
  }

  public function simpan()
  {
    $this->validate(['nama' => ['required', 'string', 'max:255']], [], ['nama' => 'nama kategori']);

    $kategori = KategoriOPD::create(['nama' => $this->nama]);
    $this->tutup();
    $this->toastNanti("Kategori “{$kategori->nama}” dibuat. Tambahkan OPD-nya di sini.");

    return $this->redirectRoute('admin.opd.ubah', $kategori->id, navigate: true);
  }
}
