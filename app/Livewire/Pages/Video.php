<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Youtube;
use App\Support\KanalYoutube;
use App\Support\Menu;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Semua video kegiatan (YouTube) terbaru dulu: kisi pratinjau berjudul, pencarian judul, pemutar di modal. */
class Video extends Component
{
  use WithPublicPagination;

  public const PER_HALAMAN = 12;

  #[Url(except: '')]
  public string $cari = '';

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    // Video baru dari kanal YouTube resmi (maks. sekali per 4 jam, setelah respons terkirim).
    KanalYoutube::sinkronBilaPerlu();

    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);

    $video = Youtube::query()
      ->when($kata, function ($q) use ($kata) {
        foreach ($kata as $k) {
          $q->where('judul', 'like', '%' . addcslashes($k, '%_\\') . '%');
        }
      })
      ->terbaru()
      ->paginate(self::PER_HALAMAN);

    $deskripsi = Menu::deskripsi('/event/video');

    return view('livewire.pages.video', ['video' => $video, 'kata' => trim($this->cari), 'deskripsi' => $deskripsi])
      ->title('Video Kegiatan · Pemerintah Kota Kendari')
      ->layoutData(['description' => $deskripsi]);
  }
}
