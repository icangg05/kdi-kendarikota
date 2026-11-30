<?php

namespace App\Livewire\Pages;

use App\Models\Kecamatan;
use App\Support\Demografi as DataDemografi;
use App\Support\Menu;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Demografi Kota Kendari (menu Profil): ringkasan luas kota dan peta 11 kecamatan; setelah warga memilih kecamatan
 * (?kecamatan=KODE), peta diperbesar ke kecamatan itu dengan batas kelurahan dan tabel luas per kelurahan. Luas dari /admin/demografi,
 * batas wilayah dari resources/data/peta-kendari.json (App\Support\Demografi).
 */
class Demografi extends Component
{
  #[Url(as: 'kecamatan', except: '')]
  public string $kecamatan = '';

  public function pilih(string $kode): void
  {
    $this->kecamatan = Kecamatan::where('kode', $kode)->exists() ? $kode : '';
  }

  public function render()
  {
    $kota = DataDemografi::kota();
    $geo = DataDemografi::geometri();
    $terpilih = $this->kecamatan !== '' ? Kecamatan::with('kelurahan')->withCount('kelurahan')->firstWhere('kode', $this->kecamatan) : null;

    if ($this->kecamatan !== '' && ! $terpilih) {
      $this->kecamatan = '';
    }

    $deskripsi = Menu::deskripsi('/profil/demografi');

    return view('livewire.pages.demografi', [
      'kota' => $kota,
      'geo' => $geo,
      'terpilih' => $terpilih,
      'deskripsi' => $deskripsi,
    ])->title($terpilih ? "Demografi Kecamatan {$terpilih->nama}" : 'Demografi')->layoutData(['description' => $deskripsi]);
  }
}
