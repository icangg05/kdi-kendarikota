<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\Indikator as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\DB;

/** "Kota Kendari dalam Angka" di beranda: indikator resmi (IPM, pertumbuhan ekonomi, dst.) beserta periode dan sumbernya. */
class Indikator extends HalamanDaftar
{
  protected string $labelData = 'indikator';

  public string $label = '';

  public string $nilai = '';

  public string $satuan = '';

  public string $periode = '';

  public string $sumber = '';

  public ?int $urutan = null;

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['label', 'sumber', 'periode'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('urutan')->orderBy('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.indikator';
  }

  protected function judul(): string
  {
    return 'Kota dalam angka';
  }

  protected function namaData(Eloquent $data): string
  {
    return (string) $data->label;
  }

  /** Urutan 1 sampai jumlah indikator, ditambah satu tempat di akhir bila sedang menambah. */
  private function maksUrutan(): int
  {
    return Model::count() + ($this->ubahId ? 0 : 1);
  }

  protected function dataTampilan(): array
  {
    return ['maksUrutan' => $this->maksUrutan()];
  }

  public function tambah(): void
  {
    $this->reset('label', 'nilai', 'satuan', 'periode');
    $this->sumber = 'BPS Kota Kendari';
    $this->urutan = Model::count() + 1;
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->label = (string) $data->label;
    $this->nilai = (string) $data->nilai;
    $this->satuan = (string) $data->satuan;
    $this->periode = (string) $data->periode;
    $this->sumber = (string) $data->sumber;
    $this->urutan = Model::posisi($data);
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    foreach (['label', 'nilai', 'satuan', 'periode', 'sumber'] as $isian) {
      $this->{$isian} = trim($this->{$isian});
    }

    $this->validate([
      'label' => ['required', 'string', 'max:60'],
      'nilai' => ['required', 'string', 'max:20', 'regex:/^[+-]?\d[\d.,]*$/'],
      'satuan' => ['nullable', 'string', 'max:20'],
      'periode' => ['required', 'string', 'max:40'],
      'sumber' => ['required', 'string', 'max:80'],
      'urutan' => ['required', 'integer', 'min:1', 'max:' . $this->maksUrutan()],
    ], [
      'nilai.regex' => 'Nilai hanya berisi angka, boleh dengan koma atau titik (mis. 86,36).',
      'urutan.max' => 'Urutan paling besar :max (jumlah indikator' . ($this->ubahId ? ').' : ' ditambah satu).'),
    ], ['label' => 'nama indikator', 'nilai' => 'nilai', 'periode' => 'periode', 'sumber' => 'sumber', 'urutan' => 'urutan']);

    // Simpan lalu tempatkan di urutan yang dipilih; indikator lain di posisi itu ikut bergeser.
    DB::transaction(function () {
      $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
      $data->fill([
        'label' => $this->label,
        'nilai' => $this->nilai,
        'satuan' => filled($this->satuan) ? $this->satuan : null,
        'periode' => $this->periode,
        'sumber' => $this->sumber,
        'urutan' => $data->exists ? $data->urutan : $this->urutan,
      ])->save();

      Model::tempatkan($data, $this->urutan);
    });

    $this->tutup();
    $this->toast($this->ubahId ? 'Indikator diperbarui.' : 'Indikator ditambahkan.');
  }
}
