<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Kecamatan;
use App\Models\Pengaturan;
use Illuminate\Database\Eloquent\Builder;

/**
 * Luas wilayah untuk peta beranda & /profil/demografi: luas per kecamatan dan sumber datanya. Hanya luas yang dikelola
 * (supaya admin tidak perlu mengisi banyak angka). Kecamatan/kelurahan mengikuti kode Kepmendagri, jadi tidak ditambah
 * atau dihapus di sini; luas kelurahan diubah di DemografiKelurahan.
 */
class Demografi extends HalamanDaftar
{
  protected string $labelData = 'kecamatan';

  protected bool $bolehHapus = false;

  public string $sumber = '';

  public ?string $luas_km2 = null;

  public function mount(): void
  {
    $this->sumber = (string) Pengaturan::where('slug', 'demografi_sumber')->value('value');
  }

  protected function query(): Builder
  {
    return Kecamatan::query()->withCount('kelurahan');
  }

  protected function kolomCari(): array
  {
    return ['nama', 'kode', 'ibukota'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('kode');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.demografi';
  }

  protected function judul(): string
  {
    return 'Demografi';
  }

  public function simpanSumber(): void
  {
    $this->validate(['sumber' => ['required', 'string', 'max:255']], [], ['sumber' => 'sumber data']);

    Pengaturan::updateOrCreate(['slug' => 'demografi_sumber'], ['label' => 'Demografi: Sumber data', 'value' => trim($this->sumber)]);

    $this->toast('Sumber data disimpan.');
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
    $this->toast("Luas Kecamatan {$data->nama} diperbarui.");
  }

  protected function dataTampilan(): array
  {
    return [
      'totalLuas' => (float) Kecamatan::sum('luas_km2'),
      'namaUbah' => $this->ubahId ? Kecamatan::find($this->ubahId)?->nama : null,
    ];
  }
}
