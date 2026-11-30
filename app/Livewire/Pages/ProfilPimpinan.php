<?php

namespace App\Livewire\Pages;

use App\Models\Pejabat;
use App\Support\Menu;
use Livewire\Component;

/** Profil Wali Kota (jabatan 1) dan Wakil Wali Kota (jabatan 2). */
class ProfilPimpinan extends Component
{
  public int $jabatan;

  public function mount(int $jabatan): void
  {
    $this->jabatan = $jabatan;
  }

  public function render()
  {
    [$judul, $href] = $this->jabatan === 1
      ? ['Profil Wali Kota', '/profil/walikota']
      : ['Profil Wakil Wali Kota', '/profil/wakil-walikota'];

    $deskripsi = Menu::deskripsi($href);
    $data = Pejabat::with('jabatan')->where('jabatan_id', $this->jabatan)->first();
    // Pasangan pimpinan (Wali Kota <-> Wakil) untuk tautan "lihat juga" di bawah biodata.
    $pasangan = Pejabat::with('jabatan')->where('jabatan_id', $this->jabatan === 1 ? 2 : 1)->first();
    $hrefPasangan = $this->jabatan === 1 ? '/profil/wakil-walikota' : '/profil/walikota';

    return view('livewire.pages.profil-pimpinan', compact('judul', 'href', 'deskripsi', 'data', 'pasangan', 'hrefPasangan'))
      ->title($judul)
      ->layoutData([
        'description' => $deskripsi,
        'image'       => \App\Support\Gambar::ada($data?->foto) ? asset('storage/' . $data->foto) : null,
      ]);
  }
}
