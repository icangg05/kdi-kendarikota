<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\GeserUrutan;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Aplikasi as Model;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Aplikasi layanan. Urutannya (1..N) menentukan urutan di halaman Aplikasi Layanan dan 12 teratas tampil di Akses Cepat
 * beranda. Urutan diatur dengan seret-lepas di tabel atau isian urutan di form (seperti Kota dalam angka).
 */
class Aplikasi extends HalamanDaftar
{
  use GeserUrutan;
  use SimpanBerkas;

  protected string $labelData = 'aplikasi';

  public string $nama = '';

  public string $link = '';

  public string $keterangan = '';

  public ?int $urutan = null;

  public ?string $icon = null;

  public $gambarBaru = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['nama', 'link', 'keterangan'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'nama', 'urutan' => 'urutan', 'link' => 'link'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('urutan')->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.aplikasi';
  }

  /** Urutan 1 sampai jumlah aplikasi, ditambah satu tempat di akhir bila sedang menambah. */
  private function maksUrutan(): int
  {
    return Model::count() + ($this->ubahId ? 0 : 1);
  }

  protected function dataTampilan(): array
  {
    return ['maksUrutan' => $this->maksUrutan(), 'bisaGeser' => $this->bisaGeser(), 'maksBeranda' => Model::MAKS_BERANDA];
  }

  public function tambah(): void
  {
    $this->reset('nama', 'link', 'keterangan', 'icon', 'gambarBaru');
    $this->urutan = Model::count() + 1;
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru');
    $this->nama = (string) $data->nama;
    $this->link = (string) $data->link;
    $this->keterangan = (string) $data->keterangan;
    $this->urutan = Model::posisi($data);
    $this->icon = $data->icon;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255'],
      'link' => ['required', 'string', 'max:255'],
      'keterangan' => ['nullable', 'string', 'max:' . Model::MAKS_KETERANGAN],
      'urutan' => ['required', 'integer', 'min:1', 'max:' . $this->maksUrutan()],
      'gambarBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [
      'urutan.max' => 'Urutan paling besar :max (jumlah aplikasi' . ($this->ubahId ? ').' : ' ditambah satu).'),
    ], ['link' => 'link aplikasi', 'keterangan' => 'deskripsi singkat', 'gambarBaru' => 'ikon']);

    // Simpan lalu tempatkan di urutan yang dipilih; aplikasi lain di posisi itu ikut bergeser.
    DB::transaction(function () {
      $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
      $data->fill([
        'nama' => $this->nama,
        'link' => $this->link,
        'keterangan' => filled($this->keterangan) ? $this->keterangan : null,
        'urutan' => $data->exists ? $data->urutan : $this->urutan,
        'icon' => $this->gambarAkhir($data->icon, $this->gambarBaru, false, 'icon-aplikasi'),
      ])->save();

      Model::tempatkan($data, $this->urutan);
    });

    $this->tutup();
    $this->toast($this->ubahId ? 'Aplikasi diperbarui.' : 'Aplikasi ditambahkan.');
  }
}
