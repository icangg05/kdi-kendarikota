<?php

namespace App\Livewire\Pages;

use App\Models\DokumenIPKD;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail dokumen IPKD + pratinjau (arsip zip/rar hanya bisa diunduh). Alamatnya memakai kode samaran
 * (/ppid/ipkd/show/KODE, App\Support\Samaran); ID angka dari tautan lama dialihkan permanen ke kodenya. Yang disimpan di
 * komponen hanya kode (bukan model), jadi ID database tidak ikut tercetak di snapshot Livewire.
 */
class IpkdDetail extends Component
{
  #[Locked]
  public string $kode = '';

  public function mount(string $kode): void
  {
    [$dokumen, $lama] = DokumenIPKD::dariTautan($kode);
    if ($lama) {
      abort(redirect()->route('ipkd-detail', $dokumen->kodeSamaran(), 301));
    }
    $this->kode = $dokumen->kodeSamaran();
  }

  public function render()
  {
    $dokumen = DokumenIPKD::dariKodeSamaranAtau404($this->kode);
    $tahun = $dokumen->tgl_publish ? Carbon::parse($dokumen->tgl_publish)->format('Y') : $dokumen->tahun_pelaporan;

    return view('livewire.pages.ipkd-detail', ['dokumen' => $dokumen, 'tahun' => $tahun])
      ->title($dokumen->judul . ' - IPKD')
      ->layoutData(['description' => "Dokumen pelaporan IPKD: {$dokumen->judul}"]);
  }
}
