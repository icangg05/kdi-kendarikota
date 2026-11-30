<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Twibbon;
use App\Support\Gambar;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Twibbon (/all-twibbon): kisi bingkai terbaru dulu + satu generator (layar penuh di ponsel, dialog di desktop; Alpine
 * "pembuatTwibbon"). Tautan langsung ke satu bingkai: /all-twibbon?twibbon=KODE (kode samaran, App\Support\Samaran; dulu
 * halaman /twibbon/{id}, kini dialihkan ke sini, begitu juga ?twibbon= berisi ID angka lama); generatornya langsung terbuka dan
 * judul/gambar pratinjau tautan mengikuti bingkai itu.
 */
class DaftarTwibbon extends Component
{
  use WithPublicPagination;

  /** 2 kolom ponsel × 6, 3 kolom × 4, 4 kolom × 3. */
  public const PER_HALAMAN = 12;

  /** Bingkai dari tautan langsung ?twibbon=KODE (dibuka saat halaman dimuat). */
  #[Locked]
  public ?array $awal = null;

  public function mount(): void
  {
    $nilai = (string) request()->query('twibbon', '');
    if ($nilai === '') {
      return;
    }

    $twibbon = Twibbon::dariKodeSamaran($nilai);
    if (! $twibbon && ctype_digit($nilai) && ($lama = Twibbon::find((int) $nilai))) {
      abort(redirect('/all-twibbon?twibbon=' . $lama->kodeSamaran(), 301));
    }
    $this->awal = $twibbon?->dataGenerator();
  }

  public function render()
  {
    $twibbon = Twibbon::orderByDesc('id')->paginate(self::PER_HALAMAN);
    $layout = ['description' => 'Twibbon resmi Pemerintah Kota Kendari: pilih bingkai, unggah foto, atur posisinya, lalu unduh dan bagikan.'];
    $judul = 'Twibbon Kota Kendari';

    if ($this->awal) {
      $judul = $this->awal['judul'] . ' · Twibbon Kota Kendari';
      $layout['description'] = 'Buat twibbon ' . $this->awal['judul'] . ' Pemerintah Kota Kendari: unggah foto, atur posisi, lalu unduh dan bagikan.';
      $layout['image'] = Gambar::url(Twibbon::dariKodeSamaran($this->awal['kode'])?->img, 'twibbon');
    }

    return view('livewire.pages.daftar-twibbon', ['twibbon' => $twibbon, 'jumlah' => $twibbon->total()])
      ->title($judul)
      ->layoutData($layout);
  }
}
