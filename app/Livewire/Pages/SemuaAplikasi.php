<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Aplikasi;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Aplikasi Layanan (/aplikasi; dulu /all-sub-domain; menu Direktori): kisi 3 kolom × 7 baris per halaman, urut menurut
 * urutan admin lalu nama, pencarian per kata pada nama, deskripsi singkat, dan alamat situs.
 */
class SemuaAplikasi extends Component
{
  use WithPublicPagination;

  /** 7 baris × 3 kolom (desktop). */
  public const PER_HALAMAN = 21;

  #[Url(except: '')]
  public string $cari = '';

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);

    $aplikasi = Aplikasi::query()
      ->when($kata, function ($q) use ($kata) {
        foreach ($kata as $k) {
          $pola = '%' . addcslashes($k, '%_\\') . '%';
          $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('keterangan', 'like', $pola)->orWhere('link', 'like', $pola));
        }
      })
      ->orderBy('urutan')->orderBy('id')
      ->paginate(self::PER_HALAMAN);

    return view('livewire.pages.semua-aplikasi', [
      'aplikasi' => $aplikasi,
      'total'    => $kata ? Aplikasi::count() : $aplikasi->total(),
      'kata'     => trim($this->cari),
    ])->title('Aplikasi Layanan · Pemerintah Kota Kendari')
      ->layoutData(['description' => 'Aplikasi dan situs layanan resmi Pemerintah Kota Kendari: cari menurut nama, lalu buka langsung dari portal.']);
  }
}
