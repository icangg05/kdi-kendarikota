<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithTabelData;
use App\Models\DokumenIPKD;
use App\Support\Gambar;
use App\Support\Tautan;
use App\Support\Teks;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tabel data dokumen pelaporan IPKD per tahun pelaporan: /ppid/ipkd (tahun terbaru) atau /ppid/ipkd/pelaporan/{tahun}.
 * Ganti tahun diproses di tempat (tanpa memuat ulang halaman, posisi gulir & fokus tetap); alamatnya diperbarui ke
 * /ppid/ipkd/pelaporan/{tahun}. Pencarian, rentang tanggal terbit, urutan kolom, baris per halaman: WithTabelData.
 */
class Ipkd extends Component
{
  use WithTabelData;

  /** Tahun pelaporan aktif (string karena terikat ke pilihan bersaringan). */
  public string $tahun = '';

  /** Tahun terbaru yang ada datanya: tujuan tombol Reset. */
  #[Locked]
  public string $tahunBawaan = '';

  #[Url(as: 'cari', except: '')]
  public string $cari = '';

  public function mount(?string $tahun = null): void
  {
    abort_unless($tahun === null || ctype_digit($tahun), 404);
    $this->tahunBawaan = (string) ((int) DokumenIPKD::max('tahun_pelaporan') ?: '');
    $this->tahun = $tahun ?? $this->tahunBawaan;
    if ($this->cari === '' && filled(request()->query('search'))) {
      $this->cari = (string) request()->query('search');
    }
  }

  protected function kolomUrut(): array
  {
    return [
      'terbit'   => ['tgl_publish', 'desc'],
      'judul'    => ['judul', 'asc'],
      'disahkan' => ['tgl_disahkan', 'desc'],
    ];
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  /** Tahun dipilih: hanya tahun yang ada datanya; alamat & judul tab ikut diperbarui tanpa memuat ulang halaman. */
  public function updatedTahun(): void
  {
    if (! ctype_digit($this->tahun) || ! DokumenIPKD::where('tahun_pelaporan', (int) $this->tahun)->exists()) {
      $this->tahun = $this->tahunBawaan;
    }
    $this->resetPage();
    $this->perbaruiAlamatTahun();
  }

  /** Tahun lain dari tahun terbaru termasuk saringan aktif: tombol Reset muncul dan mengembalikannya. */
  protected function saringanHalamanAktif(): bool
  {
    return $this->tahun !== $this->tahunBawaan;
  }

  protected function resetSaringanHalaman(): void
  {
    if ($this->tahun !== $this->tahunBawaan) {
      $this->tahun = $this->tahunBawaan;
      $this->perbaruiAlamatTahun();
    }
  }

  /** Alamat & judul tab mengikuti tahun aktif tanpa memuat ulang halaman. */
  private function perbaruiAlamatTahun(): void
  {
    $url = route('menu-ipkd', $this->tahun);
    $judul = 'Dokumen Pelaporan IPKD ' . $this->tahun . ' · PPID Kota Kendari';
    $this->js('const u = new URL(' . json_encode($url) . '); u.search = location.search; history.replaceState(history.state, "", u); const t = document.title, i = t.indexOf(" | "); document.title = ' . json_encode($judul) . ' + (i > -1 ? t.slice(i) : "");');
  }

  public function render()
  {
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);
    $tahun = (int) $this->tahun;

    $kueri = $this->saringTanggal(DokumenIPKD::where('tahun_pelaporan', $tahun), 'tgl_publish')
      ->when($kata, function ($q) use ($kata) {
        foreach ($kata as $k) {
          $q->where('judul', 'like', '%' . addcslashes($k, '%_\\') . '%');
        }
      });
    $dokumen = $this->urutkanKueri($kueri)->paginate($this->perHalamanAngka());

    $awal = $dokumen->firstItem() ?? 1;
    $baris = $dokumen->getCollection()->values()->map(function (DokumenIPKD $d, int $i) use ($awal) {
      $terbit = $d->tgl_publish ? Carbon::parse($d->tgl_publish)->locale('id') : null;
      $sah = $d->tgl_disahkan ? Carbon::parse($d->tgl_disahkan)->locale('id') : null;
      // Berkas dianggap ada hanya bila fisiknya ada di disk (atau tautan luar).
      $ada = $d->lampiran && (str_starts_with($d->lampiran, 'http') || Gambar::ada($d->lampiran));

      return [
        'no'        => $awal + $i,
        'id'        => $d->kodeSamaran(),
        'judul'     => Teks::judul($d->judul),
        'href'      => route('ipkd-detail', $d->kodeSamaran()),
        'disahkan'  => $sah?->translatedFormat('j M Y'),
        'sahIso'    => $sah?->toDateString(),
        'terbit'    => $terbit?->translatedFormat('j M Y'),
        'terbitIso' => $terbit?->toDateString(),
        'berkas'    => $ada ? Tautan::jenis($d->lampiran) : null,
        'unduh'     => $ada ? route('download-ipkd', $d->kodeSamaran()) : null,
      ];
    });

    $daftarTahun = DokumenIPKD::whereNotNull('tahun_pelaporan')
      ->selectRaw('tahun_pelaporan AS tahun, COUNT(*) AS jumlah')->groupBy('tahun_pelaporan')->orderByDesc('tahun_pelaporan')
      ->get()->map(fn ($r) => ['nilai' => (string) $r->tahun, 'label' => (string) $r->tahun, 'jumlah' => (int) $r->jumlah]);

    return view('livewire.pages.ipkd', [
      'dokumen'     => $dokumen,
      'baris'       => $baris,
      'daftarTahun' => $daftarTahun,
      'kata'        => trim($this->cari),
      'saringAktif' => trim($this->cari) !== '' || $this->saringanTanggalAktif(),
      'bisaReset'   => $this->adaSaringan(),
      'ketTanggal'  => $this->keteranganTanggal(),
    ])->title('Dokumen Pelaporan IPKD ' . $this->tahun . ' · PPID Kota Kendari')
      ->layoutData([
        'description' => 'Dokumen pelaporan IPKD Pemerintah Kota Kendari tahun ' . $this->tahun . '.',
        // /ppid/ipkd menampilkan tahun terbaru; kanoniknya alamat bertahun yang juga dipakai saat tahun diganti.
        'canonical'   => $this->tahun !== '' ? route('menu-ipkd', $this->tahun) : null,
      ]);
  }
}
