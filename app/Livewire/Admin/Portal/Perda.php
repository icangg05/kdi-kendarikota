<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\BerkasAtauTautan;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Perda as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Carbon;

class Perda extends HalamanDaftar
{
  use BerkasAtauTautan;
  use SimpanBerkas;

  protected string $labelData = 'peraturan daerah';

  public string $no_perda = '';

  public string $tentang = '';

  public string $tanggal = '';

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['no_perda', 'tentang'];
  }

  protected function kolomUrut(): array
  {
    return ['no_perda' => 'no_perda', 'tentang' => 'tentang', 'tanggal' => 'tanggal'];
  }

  /** Terbaru dulu menurut tanggal. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tanggal')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.perda';
  }

  protected function judul(): string
  {
    return 'Peraturan daerah';
  }

  protected function namaData(Eloquent $data): string
  {
    return "Perda {$data->no_perda}";
  }

  public function tambah(): void
  {
    $this->reset('no_perda', 'tentang');
    $this->isiBerkasAtauTautan(null, 'tautan');
    $this->tanggal = now()->format('Y-m-d\TH:i');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->fill($data->only(['no_perda', 'tentang']));
    $this->isiBerkasAtauTautan($data->link, 'tautan');
    $this->tanggal = $data->tanggal ? Carbon::parse($data->tanggal)->format('Y-m-d\TH:i') : '';
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'no_perda' => ['required', 'string', 'max:255'],
      'tentang' => ['required', 'string'],
      'tanggal' => ['required', 'date'],
      ...$this->aturanBerkasAtauTautan('pdf'),
    ], [
      'berkasBaru.mimes' => 'Naskah perda harus berupa PDF.',
      'berkasBaru.extensions' => 'Naskah perda harus berupa PDF.',
    ], ['no_perda' => 'nomor perda', 'tanggal' => 'tanggal unggah', 'tautan' => 'tautan dokumen', 'berkasBaru' => 'naskah perda']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'no_perda' => $this->no_perda,
      'tentang' => $this->tentang,
      'tanggal' => Carbon::parse($this->tanggal),
      'link' => $this->linkAkhir('dokumen/perda'),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Peraturan daerah diperbarui.' : 'Peraturan daerah ditambahkan.');
  }
}
