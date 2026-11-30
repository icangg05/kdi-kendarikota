<?php

namespace App\Livewire\Pages;

use App\Models\Halaman;
use App\Models\RuangLingkup;
use App\Support\Menu;
use Livewire\Component;

/** Sejarah Kota Kendari, Visi & Misi, Ruang Lingkup (jenis dikirim lewat route defaults). */
class HalamanProfil extends Component
{
  public string $jenis;

  public function mount(string $jenis): void
  {
    $this->jenis = $jenis;
  }

  public function render()
  {
    [$judul, $href, $data] = match ($this->jenis) {
      'sejarah'       => ['Sejarah Kota Kendari', '/profil/sejarah-kota-kendari', Halaman::first()],
      'visi-misi'     => ['Visi & Misi', '/profil/visi-misi', Halaman::findOrFail(2)],
      'ruang-lingkup' => ['Ruang Lingkup', '/profil/ruang-lingkup', RuangLingkup::first()],
    };

    $deskripsi = Menu::deskripsi($href);

    return view('livewire.pages.halaman-profil', [
      'judul'        => $judul,
      'href'         => $href,
      'deskripsi'    => $deskripsi,
      'data'         => $data,
      'ruangLingkup' => $this->jenis === 'ruang-lingkup',
    ])->title($judul)->layoutData(['description' => $deskripsi]);
  }
}
