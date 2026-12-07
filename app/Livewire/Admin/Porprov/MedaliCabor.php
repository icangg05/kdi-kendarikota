<?php

namespace App\Livewire\Admin\Porprov;

use App\Livewire\Admin\Komponen;
use App\Models\PorprovMedaliCabor;
use App\Support\Porprov;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;

/**
 * Medali Kota Kendari per cabang olahraga (46 cabor, urutan lembar rekap Kendari; diisi lewat migrasi). Jumlahnya menjadi
 * perolehan Kota Kendari di klasemen, dan rinciannya tampil saat baris Kota Kendari di klasemen web diklik (permintaan
 * Kabid Kominfo, Des 2026). Cara isi sama dengan Perolehan medali: ketik, lalu Simpan sekaligus.
 */
class MedaliCabor extends Komponen
{
  use IsianMedali;

  protected string $kunciPanel = 'porprov';

  public function mount(): void
  {
    $this->muatMedali();
  }

  /** Simpan semua sel yang berubah, lalu samakan medali Kota Kendari di klasemen dengan jumlah per cabor. */
  public function simpan(): void
  {
    $ubah = $this->perubahanMedali();
    if (! $ubah) {
      return;
    }

    DB::transaction(function () use ($ubah) {
      foreach (PorprovMedaliCabor::whereKey(array_keys($ubah))->get() as $cabor) {
        $cabor->update($ubah[$cabor->id]);
      }
      Porprov::sinkronkanKendari();
    });
    Once::flush();
    $this->muatMedali();
    $this->toast(array_sum(array_map('count', $ubah)) . ' angka medali disimpan. Total Kota Kendari di klasemen ikut diperbarui.');
  }

  private function muatMedali(): void
  {
    $this->asli = PorprovMedaliCabor::query()
      ->get(['id', ...array_keys(Medali::KOLOM)])
      ->mapWithKeys(fn (PorprovMedaliCabor $c) => [$c->id => $c->only(array_keys(Medali::KOLOM))])
      ->all();
    $this->medali = array_map(fn (array $baris) => array_map('strval', $baris), $this->asli);
  }

  public function render()
  {
    $cabor = PorprovMedaliCabor::query()->orderBy('urutan')->get();
    $ringkasan = Porprov::ringkasan();

    return view('livewire.admin.porprov.medali-cabor', [
      'cabor' => $cabor,
      'ringkasan' => $ringkasan,
      'peringkat' => $ringkasan['kendari']['peringkat'] ?? null,
      'jumlah' => collect(Medali::KOLOM)->keys()->mapWithKeys(fn ($k) => [$k => $cabor->sum($k)]),
      'meraih' => $cabor->filter(fn (PorprovMedaliCabor $c) => $c->emas + $c->perak + $c->perunggu > 0)->count(),
    ])->title('Medali Kendari per cabor');
  }
}
