<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Agenda as ModelAgenda;
use App\Support\Menu;
use App\Support\Porprov;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Agenda kegiatan Pemerintah Kota Kendari, bergaya halaman event: "Mendatang" (terdekat dulu, yang pertama disorot)
 * dan "Terlaksana" (terbaru dulu, bisa disaring per tahun), sebagai linimasa per bulan.
 * Tanpa pilihan di URL: tab "Mendatang" bila ada agendanya, selain itu "Terlaksana" dengan baris status tanggal agenda
 * terakhir.
 */
class Agenda extends Component
{
  use WithPublicPagination;

  #[Url(except: '')]
  public string $waktu = '';

  #[Url(except: '')]
  public string $tahun = '';

  #[Url(except: '')]
  public string $cari = '';

  public function updatedWaktu(): void
  {
    $this->tahun = '';
    $this->resetPage();
  }

  public function updatedTahun(): void
  {
    $this->resetPage();
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $hariIni = now(Porprov::TZ)->startOfDay();
    $kata = trim($this->cari);

    // Cocok per kata pada nama, keterangan, atau tempat: "rapat samaturu" menemukan rapat di Aula Samaturu.
    $dasar = fn () => ModelAgenda::query()->when($kata !== '', function ($q) use ($kata) {
      foreach (preg_split('/\s+/', $kata, -1, PREG_SPLIT_NO_EMPTY) as $bagian) {
        $pola = '%' . addcslashes($bagian, '%_\\') . '%';
        $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('deskripsi', 'like', $pola)->orWhere('lokasi', 'like', $pola));
      }
    });

    $jumlah = [
      'mendatang'  => $dasar()->where('tanggal', '>=', $hariIni->toDateString())->count(),
      'terlaksana' => $dasar()->where('tanggal', '<', $hariIni->toDateString())->count(),
    ];

    // Tab bawaan ditentukan dari data (tidak ikut pencarian), jadi kata kunci yang sama selalu berperilaku sama:
    // hasil yang hanya ada di tab lain ditawarkan lewat status kosong, tab tidak berpindah diam-diam.
    $adaMendatang = ModelAgenda::where('tanggal', '>=', $hariIni->toDateString())->exists();
    $waktu = in_array($this->waktu, ['mendatang', 'terlaksana'], true)
      ? $this->waktu
      : ($adaMendatang ? 'mendatang' : 'terlaksana');
    // Tanpa agenda mendatang: tanggal agenda terakhir untuk baris status di tab Terlaksana.
    $terakhir = $adaMendatang ? null : ModelAgenda::where('tanggal', '<', $hariIni->toDateString())->max('tanggal');

    $daftarTahun = $waktu === 'terlaksana'
      ? $dasar()->where('tanggal', '<', $hariIni->toDateString())
        ->selectRaw('YEAR(tanggal) AS tahun, COUNT(*) AS jumlah')->groupBy('tahun')->orderByDesc('tahun')
        ->pluck('jumlah', 'tahun')
      : collect();
    $tahun = $daftarTahun->has((int) $this->tahun) ? (int) $this->tahun : null;

    $agenda = $dasar()
      ->when($waktu === 'mendatang', fn ($q) => $q->where('tanggal', '>=', $hariIni->toDateString())->orderBy('tanggal')->orderBy('id'))
      ->when($waktu === 'terlaksana', fn ($q) => $q->where('tanggal', '<', $hariIni->toDateString())
        ->when($tahun, fn ($q) => $q->whereYear('tanggal', $tahun))
        ->orderByDesc('tanggal')->orderByDesc('id'))
      ->paginate(12);

    // Agenda terdekat disorot besar di halaman pertama "Mendatang" (tanpa pencarian); sisanya per bulan.
    $sorotan = $waktu === 'mendatang' && $kata === '' && $agenda->onFirstPage() ? $agenda->first() : null;
    $kelompok = $agenda->getCollection()
      ->when($sorotan, fn ($c) => $c->slice(1))
      ->groupBy(fn ($item) => $item->tanggal->format('Y-m'));

    $deskripsi = Menu::deskripsi('/event/agenda');

    return view('livewire.pages.agenda', [
      'agenda'      => $agenda,
      'sorotan'     => $sorotan,
      'kelompok'    => $kelompok,
      'waktuAktif'  => $waktu,
      'jumlah'      => $jumlah,
      'daftarTahun' => $daftarTahun,
      'tahunAktif'  => $tahun,
      'kata'        => $kata,
      'hariIni'     => $hariIni,
      'terakhir'    => $terakhir ? \Illuminate\Support\Carbon::parse($terakhir) : null,
      'deskripsi'   => $deskripsi,
    ])->title('Agenda')->layoutData(['description' => $deskripsi]);
  }
}
