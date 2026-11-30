<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Pengumuman as ModelPengumuman;
use App\Support\Menu;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pengumuman resmi perangkat daerah: terbaru disorot, sisanya daftar bertanggal. Bisa dicari (judul atau sumber)
 * dan disaring per sumber (perangkat daerah penerbit).
 */
class Pengumuman extends Component
{
  use WithPublicPagination;

  /** Pengumuman diberi tanda "Baru" selama N hari setelah diunggah. */
  public const HARI_BARU = 14;

  #[Url(except: '')]
  public string $cari = '';

  #[Url(except: '')]
  public string $sumber = '';

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function updatedSumber(): void
  {
    $this->resetPage();
  }

  public function tampilkanSemua(): void
  {
    $this->reset('cari', 'sumber');
    $this->resetPage();
  }

  public function render()
  {
    $kata = trim($this->cari);
    $dasar = fn () => ModelPengumuman::query()->when($kata !== '', function ($q) use ($kata) {
      foreach (preg_split('/\s+/', $kata, -1, PREG_SPLIT_NO_EMPTY) as $bagian) {
        $pola = '%' . addcslashes($bagian, '%_\\') . '%';
        $q->where(fn ($w) => $w->where('judul', 'like', $pola)->orWhere('sumber', 'like', $pola));
      }
    });

    // Sumber dengan jumlahnya (ikut pencarian); pilihan di URL yang tidak ada di daftar diabaikan.
    $daftarSumber = $dasar()->selectRaw('TRIM(sumber) AS nama, COUNT(*) AS jumlah')->groupBy('nama')
      ->orderByDesc('jumlah')->orderBy('nama')->pluck('jumlah', 'nama');
    $sumber = $daftarSumber->keys()->first(fn ($nama) => strcasecmp($nama, trim($this->sumber)) === 0);

    $pengumuman = $dasar()
      ->when($sumber, fn ($q) => $q->whereRaw('TRIM(sumber) = ?', [$sumber]))
      ->orderByDesc('tanggal')->orderByDesc('id')
      ->paginate(10);

    $sorotan = $kata === '' && ! $sumber && $pengumuman->onFirstPage() ? $pengumuman->first() : null;
    $daftar = $pengumuman->getCollection()->when($sorotan, fn ($c) => $c->slice(1));

    $deskripsi = Menu::deskripsi('/event/pengumuman');

    return view('livewire.pages.pengumuman', [
      'pengumuman'   => $pengumuman,
      'sorotan'      => $sorotan,
      'daftar'       => $daftar,
      'daftarSumber' => $daftarSumber,
      'sumberAktif'  => $sumber,
      'kata'         => $kata,
      'batasBaru'    => now()->subDays(self::HARI_BARU),
      'deskripsi'    => $deskripsi,
    ])->title('Pengumuman')->layoutData(['description' => $deskripsi]);
  }
}
