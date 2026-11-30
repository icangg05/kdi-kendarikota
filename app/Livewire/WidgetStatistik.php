<?php

namespace App\Livewire;

use App\Support\PortalData;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/** Panel "Statistik Kunjungan" di sisi kanan layar. Lazy agar panggilan Google Analytics tidak menahan halaman. */
#[Lazy]
class WidgetStatistik extends Component
{
  public function placeholder()
  {
    return view('livewire.widget-statistik', ['angka' => null]);
  }

  public function render(PortalData $portal)
  {
    return view('livewire.widget-statistik', ['angka' => $portal->analytics()]);
  }
}
