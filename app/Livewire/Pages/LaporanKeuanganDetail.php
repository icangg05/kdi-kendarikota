<?php

namespace App\Livewire\Pages;

use App\Models\LaporanKeuangan as Laporan;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail satu laporan keuangan + pratinjau (/laporan-keuangan/dokumen/KODE; kode samaran, bukan ID). Jumlah dilihat
 * bertambah sekali tiap halaman dibuka. Berkasnya unggahan sendiri atau dokumen IPKD yang ditautkan (Laporan::berkas()).
 */
class LaporanKeuanganDetail extends Component
{
  #[Locked]
  public string $kode = '';

  public function mount(string $kode): void
  {
    $laporan = Laporan::dariKodeSamaranAtau404($kode);
    // Lewat query dasar: hitungan dilihat tidak mengubah updated_at (dipakai admin untuk melihat perubahan isi).
    Laporan::whereKey($laporan->getKey())->toBase()->increment('total_lihat');
    $this->kode = $laporan->kodeSamaran();
  }

  public function render()
  {
    $laporan = Laporan::dariKodeSamaranAtau404($this->kode)->load('ipkd');

    return view('livewire.pages.laporan-keuangan-detail', [
      'laporan'  => $laporan,
      'urlTahun' => Laporan::urlTahun((string) $laporan->tahun_anggaran),
    ])->title($laporan->judul . ' TA ' . $laporan->tahun_anggaran . ' - Laporan Keuangan')
      ->layoutData(['description' => "Laporan keuangan Pemerintah Kota Kendari: {$laporan->judul}, tahun anggaran {$laporan->tahun_anggaran}."]);
  }
}
