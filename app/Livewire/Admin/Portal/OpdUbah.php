<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\KategoriOPD;
use App\Models\OPD;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

/** Satu kategori OPD: ubah namanya, lalu kelola OPD di dalamnya (nama dan dokumen PDF). */
class OpdUbah extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $labelData = 'OPD';

  #[Locked]
  public int $kategoriId;

  public string $namaKategori = '';

  public string $nama = '';

  public string|int $kategori_opd_id = '';

  public ?string $berkas = null;

  public $berkasBaru = null;

  public bool $kosongkanBerkas = false;

  public function mount(?int $id = null): void
  {
    $kategori = KategoriOPD::findOrFail($id);
    $this->kategoriId = $kategori->id;
    $this->namaKategori = (string) $kategori->nama;
    parent::mount();
  }

  protected function query(): Builder
  {
    return OPD::query()->where('kategori_opd_id', $this->kategoriId);
  }

  protected function kolomCari(): array
  {
    return ['nama'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'nama'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.opd-ubah';
  }

  protected function judul(): string
  {
    return $this->namaKategori ?: 'Kategori OPD';
  }

  public function simpanKategori(): void
  {
    $this->validate(['namaKategori' => ['required', 'string', 'max:255']], [], ['namaKategori' => 'nama kategori']);
    KategoriOPD::findOrFail($this->kategoriId)->update(['nama' => $this->namaKategori]);
    $this->toast('Nama kategori disimpan.');
  }

  public function tambah(): void
  {
    $this->reset('nama', 'berkas', 'berkasBaru', 'kosongkanBerkas');
    $this->kategori_opd_id = (string) $this->kategoriId;
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('berkasBaru', 'kosongkanBerkas');
    $this->nama = (string) $data->nama;
    $this->kategori_opd_id = (string) $data->kategori_opd_id;
    $this->berkas = collect((array) $data->files)->filter()->first();
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255'],
      'kategori_opd_id' => ['required', 'exists:kategori_opd,id'],
      'berkasBaru' => ['nullable', 'file', 'mimes:pdf', 'max:' . BatasUnggah::berkasKb()],
    ], ['berkasBaru.mimes' => 'Hanya berkas PDF yang diperbolehkan.'], ['kategori_opd_id' => 'kategori OPD', 'berkasBaru' => 'dokumen']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new OPD;
    $berkas = match (true) {
      $this->berkasBaru !== null => [$this->simpanDokumen($this->berkasBaru, 'dokumen')],
      $this->kosongkanBerkas => [],
      default => $data->files ?? [],
    };

    $data->fill([
      'nama' => $this->nama,
      'kategori_opd_id' => (int) $this->kategori_opd_id,
      'files' => $berkas,
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'OPD diperbarui.' : 'OPD ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    return ['daftarKategori' => KategoriOPD::orderBy('nama')->pluck('nama', 'id')];
  }
}
