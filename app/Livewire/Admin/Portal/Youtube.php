<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Youtube as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;

/**
 * Video kegiatan. Tautan YouTube utuh boleh ditempel; model menyimpan ID-nya dan mengisi judul kosong dari YouTube, juga
 * tanggal unggah & deskripsi kosong saat video baru atau tautannya diganti. Form menampilkan pratinjau langsung dari ID
 * yang diketik (lihat pratinjauYoutube di admin.js). Beranda otomatis menampilkan Model::MAKS_BERANDA video terbaru.
 */
class Youtube extends HalamanDaftar
{
  protected string $labelData = 'video';

  public string $link = '';

  public string $judul = '';

  public string $tanggal = '';

  public string $deskripsi = '';

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'link'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'tanggal' => 'tanggal'];
  }

  /** Sama dengan urutan beranda dan halaman Video: terbaru dulu. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->terbaru();
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.youtube';
  }

  protected function judul(): string
  {
    return 'Video YouTube';
  }

  protected function namaData(Eloquent $data): string
  {
    return $data->judulTampil();
  }

  public function tambah(): void
  {
    $this->reset('link', 'judul', 'tanggal', 'deskripsi');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->link = (string) $data->link;
    $this->judul = (string) $data->judul;
    $this->tanggal = (string) $data->tanggal?->toDateString();
    $this->deskripsi = (string) $data->deskripsi;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'link' => ['required', 'string', 'max:100', function (string $atribut, $nilai, $gagal) {
        if (! Model::idSah(Model::idDari((string) $nilai))) {
          $gagal('Tautan atau ID video YouTube tidak dikenali. ID video terdiri dari 11 karakter, mis. RJO4fpahbxM.');
        }
      }],
      'judul' => ['nullable', 'string', 'max:255'],
      'tanggal' => ['nullable', 'date'],
      'deskripsi' => ['nullable', 'string', 'max:5000'],
    ], [], ['link' => 'video YouTube', 'judul' => 'judul video', 'tanggal' => 'tanggal unggah', 'deskripsi' => 'deskripsi']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'link' => $this->link,
      'judul' => filled($this->judul) ? $this->judul : null,
      'tanggal' => filled($this->tanggal) ? $this->tanggal : null,
      'deskripsi' => filled(trim($this->deskripsi)) ? trim($this->deskripsi) : null,
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Video diperbarui.' : 'Video ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    // Video yang sedang tampil di beranda (terbaru), ditandai di tabel.
    return ['idBeranda' => Model::beranda()->pluck('id')->all(), 'maks' => Model::MAKS_BERANDA];
  }
}
