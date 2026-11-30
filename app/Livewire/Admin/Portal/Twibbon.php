<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Twibbon as Model;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;

/**
 * Twibbon: bingkai disimpan dua versi, WebP terkompres (`img`, untuk kartu dan daftar) dan berkas asli tanpa kompres
 * (`img_hd`, nama ..._HD_..., dipakai generator supaya hasil unduhan tajam). Paling banyak Model::MAKS_BERANDA yang
 * tampil di beranda; tanpa centang, beranda tidak menampilkan twibbon.
 */
class Twibbon extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $labelData = 'twibbon';

  public string $title = '';

  public string $slogan = '';

  public string $deskripsi = '';

  public bool $tampil_beranda = true;

  public ?string $img = null;

  public $gambarBaru = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['title', 'deskripsi'];
  }

  protected function kolomUrut(): array
  {
    return ['title' => 'title', 'deskripsi' => 'deskripsi', 'beranda' => 'tampil_beranda'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.twibbon';
  }

  private function kuotaPenuh(?int $kecuali = null): bool
  {
    return Model::where('tampil_beranda', true)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->count() >= Model::MAKS_BERANDA;
  }

  public function alihBeranda(int $id): void
  {
    $data = $this->query()->findOrFail($id);

    if (! $data->tampil_beranda && $this->kuotaPenuh()) {
      $this->toast('Sudah ' . Model::MAKS_BERANDA . ' twibbon tampil di beranda. Matikan salah satu dulu.', 'galat');

      return;
    }

    $data->update(['tampil_beranda' => ! $data->tampil_beranda]);
    $this->toast($data->tampil_beranda ? 'Twibbon tampil di beranda.' : 'Twibbon tidak lagi tampil di beranda.');
  }

  public function tambah(): void
  {
    $this->reset('title', 'slogan', 'deskripsi', 'img', 'gambarBaru');
    $this->tampil_beranda = ! $this->kuotaPenuh();
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru');
    $this->title = (string) $data->title;
    $this->slogan = (string) $data->slogan;
    $this->deskripsi = (string) $data->deskripsi;
    $this->tampil_beranda = (bool) $data->tampil_beranda;
    $this->img = $data->img;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'title' => ['required', 'string', 'max:255'],
      'slogan' => ['required', 'string', 'max:255'],
      'deskripsi' => ['required', 'string'],
      'tampil_beranda' => ['boolean', function (string $atribut, $nilai, $gagal) {
        if ($nilai && $this->kuotaPenuh($this->ubahId)) {
          $gagal('Sudah ' . Model::MAKS_BERANDA . ' twibbon tampil di beranda. Matikan salah satu dulu.');
        }
      }],
      'gambarBaru' => [filled($this->img) ? 'nullable' : 'required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['title' => 'judul', 'gambarBaru' => 'bingkai twibbon']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'title' => $this->title,
      'slogan' => $this->slogan,
      'deskripsi' => $this->deskripsi,
      'tampil_beranda' => $this->tampil_beranda,
    ]);

    if ($this->gambarBaru) {
      $folder = 'twibbon/' . date('Y');
      $data->img = $this->simpanGambar($this->gambarBaru, $folder);           // terkompres, untuk tampilan
      $data->img_hd = $this->simpanDokumen($this->gambarBaru, $folder, 'HD'); // asli, untuk generator
    }

    $data->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Twibbon diperbarui.' : 'Twibbon ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    return ['jumlahBeranda' => Model::where('tampil_beranda', true)->count(), 'maks' => Model::MAKS_BERANDA];
  }
}
