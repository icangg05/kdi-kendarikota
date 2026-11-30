<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Livewire\Admin\Portal\Direktori as HalamanDirektori;
use App\Models\Direktori;
use App\Models\Lokasi;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

/** Satu direktori: ubah nama/deskripsi, lalu kelola lokasinya (alamat, kontak, titik peta, foto). */
class DirektoriUbah extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $labelData = 'lokasi';

  #[Locked]
  public int $direktoriId;

  public string $namaDirektori = '';

  public string $deskripsiDirektori = '';

  #[Locked]
  public string $slug = '';

  public string $nama = '';

  public string|int $direktori_id = '';

  public string $alamat = '';

  public string $telp = '';

  public string $latitude = '';

  public string $longitude = '';

  public ?string $gambar = null;

  public $gambarBaru = null;

  public bool $kosongkanGambar = false;

  public function mount(?int $id = null): void
  {
    $direktori = Direktori::findOrFail($id);
    $this->direktoriId = $direktori->id;
    $this->namaDirektori = (string) $direktori->nama;
    $this->deskripsiDirektori = (string) $direktori->deskripsi;

    // Direktori lama dari panel Filament bisa belum punya slug; tanpa slug halamannya tidak bisa dibuka di portal.
    if (blank($direktori->slug)) {
      $direktori->update(['slug' => HalamanDirektori::slugUnik($direktori->nama, $direktori->id)]);
    }

    $this->slug = (string) $direktori->slug;
    parent::mount();
  }

  protected function query(): Builder
  {
    return Lokasi::query()->where('direktori_id', $this->direktoriId);
  }

  protected function kolomCari(): array
  {
    return ['nama', 'alamat'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'nama'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.direktori-ubah';
  }

  protected function judul(): string
  {
    return $this->namaDirektori ?: 'Direktori';
  }

  public function simpanDirektori(): void
  {
    $this->validate([
      'namaDirektori' => ['required', 'string', 'max:255'],
      'deskripsiDirektori' => ['nullable', 'string', 'max:255'],
    ], [], ['namaDirektori' => 'nama', 'deskripsiDirektori' => 'deskripsi']);

    Direktori::findOrFail($this->direktoriId)->update(['nama' => $this->namaDirektori, 'deskripsi' => $this->deskripsiDirektori ?: null]);
    $this->toast('Direktori disimpan.');
  }

  public function tambah(): void
  {
    $this->reset('nama', 'alamat', 'telp', 'latitude', 'longitude', 'gambar', 'gambarBaru', 'kosongkanGambar');
    $this->direktori_id = (string) $this->direktoriId;
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('gambarBaru', 'kosongkanGambar');

    foreach (['nama', 'alamat', 'telp', 'latitude', 'longitude'] as $kolom) {
      $this->{$kolom} = (string) $data->{$kolom};
    }

    $this->direktori_id = (string) $data->direktori_id;
    $this->gambar = $data->gambar;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255'],
      'direktori_id' => ['required', 'exists:direktori,id'],
      'alamat' => ['required', 'string'],
      'telp' => ['nullable', 'string', 'max:20'],
      'latitude' => ['required', 'string', 'max:50'],
      'longitude' => ['required', 'string', 'max:50'],
      'gambarBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['direktori_id' => 'direktori', 'telp' => 'nomor kontak', 'gambarBaru' => 'foto lokasi']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Lokasi;
    $data->fill([
      'nama' => $this->nama,
      'direktori_id' => (int) $this->direktori_id,
      'alamat' => $this->alamat,
      'telp' => $this->telp ?: null,
      'latitude' => trim($this->latitude),
      'longitude' => trim($this->longitude),
      'gambar' => $this->gambarAkhir($data->gambar, $this->gambarBaru, $this->kosongkanGambar, 'lokasi'),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Lokasi diperbarui.' : 'Lokasi ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    return ['daftarDirektori' => Direktori::orderBy('nama')->pluck('nama', 'id')];
  }
}
