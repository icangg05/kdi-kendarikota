<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Pejabat as ModelPejabat;
use App\Support\Menu;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pejabat pemerintah (selain wali kota & wakil), 12 per halaman, urut jabatan.
 * `cari` (nama, jabatan, atau perangkat daerah) tersimpan di URL (?cari=...), jadi hasilnya bisa dibagikan dan
 * dipakai tautan dari halaman Perangkat Daerah.
 */
class Pejabat extends Component
{
  use WithPublicPagination;

  #[Url(except: '')]
  public string $cari = '';

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $kata = trim($this->cari);
    $pola = '%' . addcslashes($kata, '%_\\') . '%';

    $pejabat = ModelPejabat::with(['jabatan', 'opd'])
      ->whereNotIn('jabatan_id', [1, 2])
      ->join('jabatan', 'pejabat.jabatan_id', '=', 'jabatan.id')
      ->when($kata !== '', fn ($q) => $q->where(fn ($w) => $w
        ->where('pejabat.nama', 'like', $pola)
        ->orWhere('jabatan.nama', 'like', $pola)
        ->orWhereHas('opd', fn ($o) => $o->where('nama', 'like', $pola))))
      ->orderBy('jabatan.sort')
      ->select('pejabat.*')
      ->paginate(12);

    // Wali Kota & Wakil tidak ada di daftar ini (punya halaman profil sendiri), tetapi warga sering mencarinya di sini:
    // bila kata cocok dengan nama/jabatan mereka, tampilkan kartu tautan ke profilnya. "walikota" (tanpa spasi) juga cocok.
    $rapat = '%' . addcslashes(str_replace(' ', '', $kata), '%_\\') . '%';
    $pimpinan = $kata === '' ? collect() : ModelPejabat::with('jabatan')
      ->whereIn('jabatan_id', [1, 2])
      ->where(fn ($w) => $w
        ->where('nama', 'like', $pola)
        ->orWhereHas('jabatan', fn ($j) => $j->whereRaw("REPLACE(nama, ' ', '') LIKE ?", [$rapat])))
      ->orderBy('jabatan_id')
      ->get();

    $deskripsi = Menu::deskripsi('/profil/pejabat-pemerintah');

    return view('livewire.pages.pejabat', compact('pejabat', 'pimpinan', 'deskripsi', 'kata'))
      ->title('Pejabat Pemerintah')
      ->layoutData(['description' => $deskripsi]);
  }
}
