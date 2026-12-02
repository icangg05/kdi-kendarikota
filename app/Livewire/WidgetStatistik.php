<?php

namespace App\Livewire;

use App\Support\PortalData;
use App\Support\StatistikPengunjung;
use Livewire\Attributes\Isolate;
use Livewire\Component;

/**
 * Panel "Statistik pengunjung" di footer. Dirender bersama halaman dari angka terakhir di cache (tanpa menunggu Google
 * Analytics); bila ada angka yang kedaluwarsa, wire:init memanggil segarkan() setelah halaman tampil lalu angkanya
 * diganti. Isolate: panggilan Google yang lama tidak ikut menahan request komponen lain.
 */
#[Isolate]
class WidgetStatistik extends Component
{
  private bool $disegarkan = false;

  public function segarkan(): void
  {
    $this->disegarkan = true;
  }

  public function render(PortalData $portal)
  {
    if ($this->disegarkan) {
      return view('livewire.widget-statistik', ['angka' => $portal->analytics(), 'memuat' => false]);
    }

    $angka = StatistikPengunjung::tersimpan();

    return view('livewire.widget-statistik', ['angka' => $angka, 'memuat' => $angka['perluDiperbarui']]);
  }
}
