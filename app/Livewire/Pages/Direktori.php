<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Direktori as ModelDirektori;
use App\Models\Lokasi;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar lokasi dalam satu direktori (wisata, rumah sakit, dst). Slug tak dikenal → 404.
 * `cari` (nama atau alamat) tersimpan di URL (?cari=...). Yang disimpan di komponen hanya slug kategori (bukan model),
 * jadi ID database tidak ikut tercetak di snapshot Livewire; detail lokasi ditaut dengan kode samaran.
 */
class Direktori extends Component
{
  use WithPublicPagination;

  #[Locked]
  public string $slug = '';

  private ?ModelDirektori $kategori = null;

  #[Url(except: '')]
  public string $cari = '';

  public function mount(string $direktori): void
  {
    $this->slug = ModelDirektori::where('slug', $direktori)->firstOrFail()->slug;
  }

  private function kategori(): ModelDirektori
  {
    return $this->kategori ??= ModelDirektori::where('slug', $this->slug)->firstOrFail();
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $kategori = $this->kategori();
    $kata = trim($this->cari);
    // Cocok per kata: "RSUD Kendari" menemukan "RSUD Kota Kendari" (tiap kata harus ada di nama atau alamat).
    $saring = function ($q) use ($kata) {
      foreach (preg_split('/\s+/', $kata, -1, PREG_SPLIT_NO_EMPTY) as $bagian) {
        $pola = '%' . addcslashes($bagian, '%_\\') . '%';
        $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('alamat', 'like', $pola));
      }
    };

    $lokasi = Lokasi::where('direktori_id', $kategori->id)
      ->when($kata !== '', $saring)
      ->orderBy('nama')
      ->paginate(12);

    // Tidak ada hasil di kategori ini: tunjukkan kategori lain yang punya kecocokan.
    $diKategoriLain = $kata !== '' && $lokasi->total() === 0
      ? Lokasi::query()->tap($saring)->where('direktori_id', '!=', $kategori->id)
        ->selectRaw('direktori_id, COUNT(*) as jumlah')->groupBy('direktori_id')->pluck('jumlah', 'direktori_id')
      : collect();
    $kategoriCocok = $diKategoriLain->isEmpty() ? collect() : ModelDirektori::whereKey($diKategoriLain->keys())->menurutUrutan()->get()
      ->map(fn ($d) => ['nama' => $d->nama, 'slug' => $d->slug, 'icon' => $d->icon, 'jumlah' => $diKategoriLain[$d->id]]);

    // Kategori lain yang punya lokasi, untuk saran saat kategori ini kosong.
    $kategoriLain = ModelDirektori::has('lokasi')
      ->withCount('lokasi')
      ->whereKeyNot($kategori->getKey())
      ->menurutUrutan()
      ->get();

    return view('livewire.pages.direktori', compact('kategori', 'lokasi', 'kata', 'kategoriLain', 'kategoriCocok'))
      ->title($kategori->nama)
      ->layoutData(['description' => $kategori->deskripsi]);
  }
}
