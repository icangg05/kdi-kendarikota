<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\BerkasAtauTautan;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\Download as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Data statistik (tabel download) untuk halaman publik /statistik. */
class Statistik extends HalamanDaftar
{
  use BerkasAtauTautan;
  use SimpanBerkas;

  protected string $labelData = 'data statistik';

  public string $judul = '';

  public string $deskripsi = '';

  public string $tanggal = '';

  protected function query(): Builder
  {
    return Model::query();
  }

  protected function kolomCari(): array
  {
    return ['judul', 'deskripsi'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'deskripsi' => 'deskripsi', 'tanggal' => 'tanggal'];
  }

  /** Terbaru dulu menurut tanggal. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tanggal')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.statistik';
  }

  protected function judul(): string
  {
    return 'Statistik';
  }

  public function tambah(): void
  {
    $this->reset('judul', 'deskripsi');
    $this->isiBerkasAtauTautan(null, 'tautan');
    $this->tanggal = now()->format('Y-m-d\TH:i');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->fill($data->only(['judul', 'deskripsi']));
    $this->isiBerkasAtauTautan($data->link, 'tautan');
    $this->tanggal = $data->tanggal ? Carbon::parse($data->tanggal)->format('Y-m-d\TH:i') : '';
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'judul' => ['required', 'string', 'max:255'],
      'deskripsi' => ['required', 'string', 'max:255'],
      'tanggal' => ['required', 'date'],
      ...$this->aturanBerkasAtauTautan('pdf,xls,xlsx,csv,doc,docx,zip,rar'),
    ], [
      'berkasBaru.mimes' => 'Berkas harus berupa PDF, Excel, CSV, Word, ZIP, atau RAR.',
      'berkasBaru.extensions' => 'Berkas harus berupa PDF, Excel, CSV, Word, ZIP, atau RAR.',
    ], ['tautan' => 'tautan data', 'berkasBaru' => 'berkas data']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new Model;
    $data->fill([
      'judul' => $this->judul,
      'deskripsi' => $this->deskripsi,
      'tanggal' => Carbon::parse($this->tanggal),
      'link' => $this->linkAkhir('dokumen/statistik'),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Data statistik diperbarui.' : 'Data statistik ditambahkan.');
  }
}
