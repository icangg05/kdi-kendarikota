<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Infografis as Model;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class Infografis extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $labelData = 'infografis';

  public string $title = '';

  public string $release = '';

  public ?string $img = null;

  public $gambarBaru = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['title'];
  }

  protected function kolomUrut(): array
  {
    return ['title' => 'title', 'release' => 'release'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.infografis';
  }

  public function tambah(): void
  {
    $this->reset('title', 'img', 'gambarBaru');
    $this->release = now()->format('Y-m-d\TH:i');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru');
    $this->fill($data->only(['title', 'img']));
    $this->release = $data->release ? Carbon::parse($data->release)->format('Y-m-d\TH:i') : '';
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'title' => ['required', 'string', 'max:255'],
      'release' => ['required', 'date'],
      'gambarBaru' => [filled($this->img) ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['title' => 'judul', 'release' => 'tanggal', 'gambarBaru' => 'gambar']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'title' => $this->title,
      'release' => Carbon::parse($this->release),
      'img' => $this->gambarAkhir($data->img, $this->gambarBaru, false, 'infografis/' . date('Y')),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Infografis diperbarui.' : 'Infografis ditambahkan.');
  }
}
