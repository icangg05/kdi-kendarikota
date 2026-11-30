<?php

namespace App\Livewire\Pages;

use App\Models\KategoriOPD;
use App\Models\Pejabat;
use App\Support\Menu;
use Livewire\Component;

/**
 * Perangkat daerah per kategori. Tiap OPD menampilkan pejabat teratasnya (urut jabatan.sort, mis. Kepala Dinas) yang
 * menaut ke halaman Pejabat dengan pencarian nama OPD itu.
 * Catatan: relasi OPD::pejabat() di model memakai kunci tebakan yang salah (o_p_d_id), jadi di sini query langsung.
 */
class PerangkatDaerah extends Component
{
  public function render()
  {
    $deskripsi = Menu::deskripsi('/profil/perangkat-daerah');

    $pimpinan = Pejabat::with('jabatan')
      ->whereNotNull('opd_id')
      ->whereNotIn('jabatan_id', [1, 2])
      ->join('jabatan', 'pejabat.jabatan_id', '=', 'jabatan.id')
      ->orderBy('jabatan.sort')
      ->select('pejabat.*')
      ->get()
      ->unique('opd_id')
      ->keyBy('opd_id');

    return view('livewire.pages.perangkat-daerah', [
      'kategori'  => KategoriOPD::with('opd')->get(),
      'pimpinan'  => $pimpinan,
      'deskripsi' => $deskripsi,
    ])->title('Perangkat Daerah')->layoutData(['description' => $deskripsi]);
  }
}
