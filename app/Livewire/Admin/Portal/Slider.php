<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Slider as Model;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;

/** Gambar hero beranda. Banner dan hero halaman masing-masing satu dan tidak bisa dihapus, hanya diganti gambarnya. */
class Slider extends HalamanDaftar
{
  use SimpanBerkas;

  public const JENIS = [
    'slider' => ['label' => 'Slider', 'lencana' => 'info'],
    'banner' => ['label' => 'Banner', 'lencana' => 'sukses'],
    'hero halaman' => ['label' => 'Hero halaman', 'lencana' => 'peringatan'],
  ];

  protected string $labelData = 'gambar slider';

  public string $jenis_gambar = 'slider';

  public ?string $image = null;

  public $gambarBaru = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('jenis_gambar')->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.slider';
  }

  protected function judul(): string
  {
    return 'Slider beranda';
  }

  protected function namaData(Eloquent $data): string
  {
    return (self::JENIS[$data->jenis_gambar]['label'] ?? 'Gambar') . " #{$data->id}";
  }

  public function konfirmasiHapus(int $id): void
  {
    abort_unless($this->query()->findOrFail($id)->jenis_gambar === 'slider', 403);
    parent::konfirmasiHapus($id);
  }

  public function konfirmasiHapusTerpilih(): void
  {
    abort(403);
  }

  public function tambah(): void
  {
    $this->reset('image', 'gambarBaru');
    $this->jenis_gambar = 'slider';
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru');
    $this->fill($data->only(['image', 'jenis_gambar']));
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'gambarBaru' => [filled($this->image) ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['gambarBaru' => 'gambar']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model(['jenis_gambar' => 'slider']);
    $data->image = $this->gambarAkhir($data->image, $this->gambarBaru, false, 'slider');
    $data->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Gambar diperbarui.' : 'Gambar slider ditambahkan.');
  }
}
