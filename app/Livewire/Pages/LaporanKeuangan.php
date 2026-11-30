<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithTabelData;
use App\Models\LaporanKeuangan as Laporan;
use App\Support\Tautan;
use App\Support\Teks;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tabel Laporan Keuangan per tahun anggaran (/laporan-keuangan = tahun bawaan, /laporan-keuangan/{tahun}); datanya dari
 * /admin-ipkd/laporan-keuangan (App\Models\LaporanKeuangan). Pola sama dengan tabel IPKD (App\Livewire\Pages\Ipkd):
 * ganti tahun di tempat dengan alamat ikut diperbarui; cari, rentang tanggal disahkan, urutan kolom, baris per halaman
 * lewat WithTabelData. Urutan bawaan menurut jenis (LKPD paling atas), lalu tanggal disahkan terbaru.
 */
class LaporanKeuangan extends Component
{
  use WithTabelData {
    urutkanKueri as urutkanKueriTabel;
  }

  /** Tahun anggaran aktif (string karena terikat ke pilihan bersaringan). */
  public string $tahun = '';

  #[Locked]
  public string $tahunBawaan = '';

  #[Url(as: 'cari', except: '')]
  public string $cari = '';

  /** Saringan jenis laporan (kunci Laporan::JENIS); kosong = semua jenis. */
  #[Url(except: '')]
  public string $jenis = '';

  public function mount(?string $tahun = null): void
  {
    abort_unless($tahun === null || ctype_digit($tahun), 404);
    $this->tahunBawaan = Laporan::tahunBawaan();
    $this->tahun = $tahun ?? $this->tahunBawaan;
  }

  protected function kolomUrut(): array
  {
    return [
      'jenis'    => ['jenis', 'asc'],
      'judul'    => ['judul', 'asc'],
      'disahkan' => ['tgl_disahkan', 'desc'],
      'dilihat'  => ['total_lihat', 'desc'],
      'diunduh'  => ['total_unduh', 'desc'],
    ];
  }

  /** Kolom jenis diurutkan menurut urutan Laporan::JENIS, bukan abjad kuncinya. */
  protected function urutkanKueri(Builder $kueri): Builder
  {
    if ($this->urutAktif() !== 'jenis') {
      return $this->urutkanKueriTabel($kueri);
    }

    return $kueri->urutJenis($this->arahAktif())->orderByDesc('tgl_disahkan')->orderBy('id');
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  /** Tahun dipilih: hanya tahun yang ada datanya; alamat & judul tab ikut diperbarui tanpa memuat ulang halaman. */
  public function updatedTahun(): void
  {
    if (! ctype_digit($this->tahun) || ! Laporan::where('tahun_anggaran', $this->tahun)->exists()) {
      $this->tahun = $this->tahunBawaan;
    }
    // Jenis yang tidak ada di tahun baru dilepas supaya tabel tidak mendadak kosong.
    if ($this->jenis !== '' && ! Laporan::where('tahun_anggaran', $this->tahun)->where('jenis', $this->jenis)->exists()) {
      $this->jenis = '';
    }
    $this->resetPage();
    $this->perbaruiAlamatTahun();
  }

  public function updatedJenis(): void
  {
    if (! isset(Laporan::JENIS[$this->jenis])) {
      $this->jenis = '';
    }
    $this->resetPage();
  }

  /** Tahun lain dari tahun bawaan termasuk saringan aktif: tombol Reset muncul dan mengembalikannya. */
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
    $url = Laporan::urlTahun($this->tahun, $this->tahunBawaan);
    $judul = 'Laporan Keuangan Tahun Anggaran ' . $this->tahun . ' · Pemerintah Kota Kendari';
    $this->js('const u = new URL(' . json_encode($url) . '); u.search = location.search; history.replaceState(history.state, "", u); const t = document.title, i = t.indexOf(" | "); document.title = ' . json_encode($judul) . ' + (i > -1 ? t.slice(i) : "");');
  }

  public function render()
  {
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);
    $jenis = isset(Laporan::JENIS[$this->jenis]) ? $this->jenis : '';

    $kueri = $this->saringTanggal(Laporan::with('ipkd:id,lampiran')->where('tahun_anggaran', $this->tahun), 'tgl_disahkan')
      ->when($jenis !== '', fn ($q) => $q->where('jenis', $jenis))
      ->when($kata, function ($q) use ($kata) {
        foreach ($kata as $k) {
          $pola = '%' . addcslashes($k, '%_\\') . '%';
          $q->where(fn ($w) => $w->where('judul', 'like', $pola)->orWhere('keterangan', 'like', $pola));
        }
      });
    $dokumen = $this->urutkanKueri($kueri)->paginate($this->perHalamanAngka());

    $awal = $dokumen->firstItem() ?? 1;
    $baris = $dokumen->getCollection()->values()->map(function (Laporan $l, int $i) use ($awal) {
      $sah = $l->tgl_disahkan?->locale('id');
      $ada = $l->berkasAda();

      return [
        'no'         => $awal + $i,
        'id'         => $l->kodeSamaran(),
        'judul'      => Teks::judul($l->judul),
        'keterangan' => $l->keterangan,
        'jenis'      => $l->labelJenisRingkas(),
        'utama'      => $l->jenis === 'lkpd',
        'disahkan'   => $sah?->translatedFormat('j M Y'),
        'sahIso'     => $sah?->toDateString(),
        'dilihat'    => (int) $l->total_lihat,
        'diunduh'    => (int) $l->total_unduh,
        'berkas'     => $ada ? Tautan::jenis($l->berkas()) : null,
        'href'       => route('laporan-keuangan.dokumen', $l->kodeSamaran()),
        'unduh'      => $ada ? route('laporan-keuangan.unduh', $l->kodeSamaran()) : null,
      ];
    });

    // Pilihan jenis: hanya yang ada di tahun aktif, urut seperti Laporan::JENIS, label ringkas + jumlah dokumen.
    $hitungJenis = Laporan::where('tahun_anggaran', $this->tahun)->selectRaw('jenis, COUNT(*) AS jumlah')->groupBy('jenis')->pluck('jumlah', 'jenis');
    $daftarJenis = collect(Laporan::JENIS_RINGKAS)->filter(fn ($label, $kunci) => isset($hitungJenis[$kunci]))
      ->map(fn ($label, $kunci) => ['nilai' => $kunci, 'label' => $label, 'jumlah' => (int) $hitungJenis[$kunci]])->values();

    $daftarTahun = Laporan::selectRaw('tahun_anggaran AS tahun, COUNT(*) AS jumlah')->groupBy('tahun_anggaran')->orderByDesc('tahun_anggaran')
      ->get()->map(fn ($r) => ['nilai' => (string) $r->tahun, 'label' => 'TA ' . $r->tahun, 'jumlah' => (int) $r->jumlah]);

    return view('livewire.pages.laporan-keuangan', [
      'dokumen'     => $dokumen,
      'baris'       => $baris,
      'daftarTahun' => $daftarTahun,
      'daftarJenis' => $daftarJenis,
      'jenisAktif'  => $jenis !== '' ? Laporan::JENIS_RINGKAS[$jenis] : null,
      'kata'        => trim($this->cari),
      'saringAktif' => trim($this->cari) !== '' || $jenis !== '' || $this->saringanTanggalAktif(),
      'bisaReset'   => $this->adaSaringan(),
      'ketTanggal'  => $this->keteranganTanggal(),
      'urlTahun'    => Laporan::urlTahun($this->tahun, $this->tahunBawaan),
    ])->title('Laporan Keuangan Tahun Anggaran ' . $this->tahun . ' · Pemerintah Kota Kendari')
      ->layoutData([
        'description' => 'Laporan Keuangan Pemerintah Daerah (LKPD) Kota Kendari tahun anggaran ' . $this->tahun . ', opini BPK, APBD, dan pertanggungjawabannya.',
        // /laporan-keuangan dan /laporan-keuangan/{tahun bawaan} berisi sama; kanoniknya alamat tanpa tahun.
        'canonical'   => Laporan::urlTahun($this->tahun, $this->tahunBawaan),
      ]);
  }
}
