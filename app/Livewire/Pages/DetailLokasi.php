<?php

namespace App\Livewire\Pages;

use App\Models\Lokasi;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail satu lokasi direktori: peta, alamat, telepon, petunjuk arah, dan lokasi lain di kategori yang sama.
 * Alamatnya /direktori/{slug}/KODE (kode samaran, App\Support\Samaran); ID angka dari tautan lama dialihkan permanen.
 * Yang disimpan di komponen hanya kode (bukan model), jadi ID database tidak ikut tercetak di snapshot Livewire.
 */
class DetailLokasi extends Component
{
  #[Locked]
  public string $kode = '';

  public function mount(string $direktori, string $lokasi): void
  {
    [$data, $lama] = Lokasi::dariTautan($lokasi);
    if ($lama) {
      abort(redirect('/direktori/' . ($data->direktori?->slug ?? $direktori) . '/' . $data->kodeSamaran(), 301));
    }
    $this->kode = $data->kodeSamaran();
  }

  public function render()
  {
    $lokasi = Lokasi::dariKodeSamaranAtau404($this->kode)->load('direktori');
    $lainnya = Lokasi::where('direktori_id', $lokasi->direktori_id)
      ->whereKeyNot($lokasi->getKey())
      ->orderBy('nama')
      ->limit(5)
      ->get();

    return view('livewire.pages.detail-lokasi', [
      'lokasi'       => $lokasi,
      'lainnya'      => $lainnya,
      'jumlahLokasi' => Lokasi::where('direktori_id', $lokasi->direktori_id)->count(),
    ])
      ->title($lokasi->nama . ' · ' . $lokasi->direktori?->nama)
      // Segmen kategori di alamat tidak diperiksa, jadi alamat bakunya dikirim sebagai kanonik.
      ->layoutData([
        'description' => $lokasi->alamat,
        'canonical'   => $lokasi->direktori ? url("/direktori/{$lokasi->direktori->slug}/{$lokasi->kodeSamaran()}") : null,
      ]);
  }
}
