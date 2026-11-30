<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

/** Luas per kelurahan dalam satu kecamatan, untuk tabel & peta di /profil/demografi. */
class DemografiKelurahan extends HalamanDaftar
{
  protected string $labelData = 'kelurahan';

  protected bool $bolehHapus = false;

  #[Locked]
  public int $kecamatanId;

  public ?string $luas_km2 = null;

  public function mount(?int $id = null): void
  {
    $this->kecamatanId = Kecamatan::findOrFail($id)->id;
  }

  public function kecamatan(): Kecamatan
  {
    return Kecamatan::findOrFail($this->kecamatanId);
  }

  protected function query(): Builder
  {
    return Kelurahan::query()->where('kecamatan_id', $this->kecamatanId);
  }

  protected function kolomCari(): array
  {
    return ['nama', 'kode'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('nama');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.demografi-kelurahan';
  }

  protected function judul(): string
  {
    return 'Kelurahan di Kecamatan ' . $this->kecamatan()->nama;
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->luas_km2 = $data->luas_km2 !== null ? (string) $data->luas_km2 : null;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    abort_unless($this->ubahId, 403);

    $this->validate(['luas_km2' => ['nullable', 'numeric', 'min:0', 'max:9999.99']], [], ['luas_km2' => 'luas']);

    $data = $this->query()->findOrFail($this->ubahId);
    $data->update(['luas_km2' => filled($this->luas_km2) ? $this->luas_km2 : null]);

    $this->tutup();
    $this->toast("Luas Kelurahan {$data->nama} diperbarui.");
  }

  protected function dataTampilan(): array
  {
    return [
      'kec' => $this->kecamatan(),
      'namaUbah' => $this->ubahId ? Kelurahan::find($this->ubahId)?->nama : null,
    ];
  }
}
