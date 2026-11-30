<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\PesanKontak;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Livewire\Attributes\Locked;

/** Kotak masuk form kontak beranda: baca (otomatis ditandai dibaca), tandai belum dibaca, hapus. */
class Pesan extends HalamanDaftar
{
  protected string $labelData = 'pesan';

  #[Locked]
  public ?int $bacaId = null;

  protected function query(): Builder
  {
    return PesanKontak::query();
  }

  protected function kolomCari(): array
  {
    return ['nama', 'email', 'subjek', 'pesan'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('created_at')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.portal.pesan';
  }

  protected function judul(): string
  {
    return 'Pesan masuk';
  }

  protected function namaData(Eloquent $data): string
  {
    return "{$data->subjek} dari {$data->nama}";
  }

  public function baca(int $id): void
  {
    $pesan = $this->query()->findOrFail($id);
    if (! $pesan->dibaca_pada) {
      $pesan->update(['dibaca_pada' => now()]);
    }
    $this->bacaId = $pesan->id;
  }

  public function tutupBaca(): void
  {
    $this->bacaId = null;
  }

  public function tandaiBelumDibaca(int $id): void
  {
    $this->query()->findOrFail($id)->update(['dibaca_pada' => null]);
    $this->bacaId = null;
    $this->toast('Pesan ditandai belum dibaca.');
  }

  public function hapus(): void
  {
    if ($this->hapusId === $this->bacaId) {
      $this->bacaId = null;
    }
    parent::hapus();
  }

  protected function dataTampilan(): array
  {
    return [
      'dibuka' => $this->bacaId ? $this->query()->find($this->bacaId) : null,
      'belumDibaca' => PesanKontak::belumDibaca(),
    ];
  }
}
