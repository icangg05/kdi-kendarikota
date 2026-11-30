<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\BerkasAtauTautan;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Arsip as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class Arsip extends HalamanDaftar
{
  use BerkasAtauTautan;
  use SimpanBerkas;

  protected string $labelData = 'arsip';

  public string $judul = '';

  public string $sumber = '';

  public string $release = '';

  public string $penetapan = '';


  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'sumber'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'sumber' => 'sumber', 'release' => 'release'];
  }

  /** Terbaru dulu menurut tanggal rilis; arsip tanpa tanggal rilis di akhir. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('release')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.arsip';
  }

  public function tambah(): void
  {
    $this->reset('judul', 'sumber', 'penetapan');
    $this->isiBerkasAtauTautan(null, 'unggah');
    $this->release = now()->format('Y-m-d\TH:i');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->fill($data->only(['judul', 'sumber']));
    $this->isiBerkasAtauTautan($data->link, 'unggah');
    $this->release = $data->release ? Carbon::parse($data->release)->format('Y-m-d\TH:i') : '';
    $this->penetapan = $data->penetapan ? Carbon::parse($data->penetapan)->format('Y-m-d\TH:i') : '';
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'judul' => ['required', 'string', 'max:255'],
      'sumber' => ['required', 'string', 'max:255'],
      'release' => ['required', 'date'],
      'penetapan' => ['nullable', 'date'],
      ...$this->aturanBerkasAtauTautan('pdf,zip,rar'),
    ], [
      'berkasBaru.mimes' => 'Berkas harus berupa PDF, ZIP, atau RAR.',
      'berkasBaru.extensions' => 'Berkas harus berupa PDF, ZIP, atau RAR.',
    ], ['release' => 'tanggal rilis', 'penetapan' => 'tanggal penetapan', 'berkasBaru' => 'berkas', 'tautan' => 'tautan dokumen']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'judul' => $this->judul,
      'sumber' => $this->sumber,
      'release' => Carbon::parse($this->release),
      'penetapan' => filled($this->penetapan) ? Carbon::parse($this->penetapan) : null,
      'link' => $this->linkAkhir('dokumen/' . date('Y')),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Arsip diperbarui.' : 'Arsip ditambahkan.');
  }
}
