<?php

namespace App\Livewire\Pages;

use App\Models\DokumenPPID;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail satu dokumen PPID + pratinjau. Jumlah dilihat bertambah sekali tiap halaman dibuka.
 * Judul & tautan "Kembali" memakai kategori dokumen itu sendiri (segmen URL hanya hiasan, seperti sebelumnya).
 * Yang disimpan di komponen hanya slug (bukan model), jadi ID database tidak ikut tercetak di snapshot Livewire.
 */
class PpidDokumen extends Component
{
  #[Locked]
  public string $slug = '';

  public function mount(string $jenisInformasi, string $slug): void
  {
    $dokumen = DokumenPPID::where('slug', $slug)->firstOrFail();
    $dokumen->increment('total_lihat');
    $this->slug = $dokumen->slug;
  }

  public function render()
  {
    $dokumen = DokumenPPID::with('user:id,name')->where('slug', $this->slug)->firstOrFail();
    $judul = Str::title(str_replace('-', ' ', (string) $dokumen->kategori));

    return view('livewire.pages.ppid-dokumen', ['dokumen' => $dokumen, 'judul' => $judul])
      ->title($dokumen->judul . ' - PPID')
      // Segmen kategori di alamat tidak diperiksa, jadi alamat bakunya dikirim sebagai kanonik.
      ->layoutData([
        'description' => "$judul: {$dokumen->judul}",
        'canonical'   => route('menuPPIDJenisInformasiDetail', [$dokumen->kategori ?: 'informasi-berkala', $dokumen->slug]),
      ]);
  }
}
