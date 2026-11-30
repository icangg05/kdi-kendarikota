<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Popup as Model;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;

/** Popup beranda: gambar informasi + tautan opsional. Hanya satu yang aktif; mengaktifkan satu mematikan yang lain. */
class Popup extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $labelData = 'popup';

  public string $judul = '';

  public string $tautan = '';

  public bool $aktif = true;

  public ?string $gambar = null;

  public $gambarBaru = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'tautan'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('aktif')->orderByDesc('updated_at')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.popup';
  }

  protected function judul(): string
  {
    return 'Popup beranda';
  }

  public function alihAktif(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $data->update(['aktif' => ! $data->aktif]);

    $this->toast($data->aktif ? 'Popup aktif di beranda. Popup lain dinonaktifkan.' : 'Popup dinonaktifkan.');
  }

  public function tambah(): void
  {
    $this->reset('judul', 'tautan', 'aktif', 'gambar', 'gambarBaru');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru');
    $this->judul = (string) $data->judul;
    $this->tautan = (string) $data->tautan;
    $this->aktif = (bool) $data->aktif;
    $this->gambar = $data->gambar;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->tautan = trim($this->tautan);

    $this->validate([
      'judul' => ['required', 'string', 'max:150'],
      'tautan' => ['nullable', 'string', 'max:500', function (string $atribut, $nilai, $gagal) {
        $diSitus = str_starts_with($nilai, '/') && ! str_starts_with($nilai, '//');
        $lengkap = filter_var($nilai, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($nilai, PHP_URL_SCHEME)), ['http', 'https'], true);

        if (! $diSitus && ! $lengkap) {
          $gagal('Tautan harus diawali https:// atau / (alamat di situs ini, mis. /porprov2026).');
        }
      }],
      'aktif' => ['boolean'],
      'gambarBaru' => [filled($this->gambar) ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['judul' => 'judul', 'tautan' => 'tautan', 'gambarBaru' => 'gambar']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'judul' => $this->judul,
      'tautan' => filled($this->tautan) ? $this->tautan : null,
      'aktif' => $this->aktif,
      'gambar' => $this->gambarAkhir($data->gambar, $this->gambarBaru, false, 'popup'),
    ])->save();

    $this->tutup();
    $this->toast(match (true) {
      (bool) $this->ubahId => 'Popup diperbarui.',
      $this->aktif => 'Popup ditambahkan dan aktif di beranda.',
      default => 'Popup ditambahkan (belum aktif).',
    });
  }
}
