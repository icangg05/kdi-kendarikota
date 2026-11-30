<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithTabelData;
use App\Models\DokumenPPID;
use App\Models\User;
use App\Support\Gambar;
use App\Support\Ppid;
use App\Support\Samaran;
use App\Support\Teks;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar Informasi Publik PPID: /ppid/daftar-informasi (semua kategori) atau /ppid/{kategori} (berkala, serta merta,
 * setiap saat). Tabel data padat: pencarian per kata pada judul & nama perangkat daerah, saringan perangkat daerah
 * bersaringan, rentang tanggal terbit, urutan kolom, dan jumlah baris per halaman (WithTabelData).
 */
class PpidJenisInformasi extends Component
{
  use WithTabelData;

  public const KATEGORI = ['informasi-berkala', 'informasi-serta-merta', 'informasi-setiap-saat'];
  public const SEMUA = 'daftar-informasi';

  #[Locked]
  public string $jenisInformasi;

  #[Url(as: 'cari', except: '')]
  public string $cari = '';

  #[Url(except: '')]
  public string $opd = '';

  public function mount(string $jenisInformasi): void
  {
    abort_unless($jenisInformasi === self::SEMUA || in_array($jenisInformasi, self::KATEGORI, true), 404);
    $this->jenisInformasi = $jenisInformasi;
    // Tautan lama memakai ?search=.
    if ($this->cari === '' && filled(request()->query('search'))) {
      $this->cari = (string) request()->query('search');
    }
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function updatedOpd(): void
  {
    $this->resetPage();
  }

  protected function kolomUrut(): array
  {
    return [
      'tanggal' => ['tanggal_publish', 'desc'],
      'judul'   => ['judul', 'asc'],
      'dilihat' => ['total_lihat', 'desc'],
      'diunduh' => ['total_unduh', 'desc'],
    ];
  }

  public function render()
  {
    $kategori = $this->jenisInformasi === self::SEMUA ? null : $this->jenisInformasi;
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);

    $dasar = fn () => $this->saringTanggal(DokumenPPID::query(), 'tanggal_publish')
      ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
      ->when($kata, function ($q) use ($kata) {
        foreach ($kata as $k) {
          $pola = '%' . addcslashes($k, '%_\\') . '%';
          $q->where(fn ($w) => $w->where('judul', 'like', $pola)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $pola)));
        }
      });

    // Perangkat daerah penerbit (ikut kategori & pencarian) untuk saringan.
    $perOpd = $dasar()->whereNotNull('users_id')->selectRaw('users_id, COUNT(*) AS jumlah')->groupBy('users_id')->pluck('jumlah', 'users_id');
    $nama = User::whereIn('id', $perOpd->keys())->pluck('name', 'id');
    // Nilai saringan = kode samaran akun OPD (bukan ID pengguna) supaya ID tidak tampil di URL (?opd=KODE).
    $daftarOpd = $perOpd->map(fn ($n, $id) => ['nilai' => Samaran::kode((int) $id, User::class), 'label' => Teks::judul($nama[$id] ?? 'Tanpa nama'), 'jumlah' => $n])
      ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values();
    $opdAktif = $this->opd !== '' ? $daftarOpd->firstWhere('nilai', $this->opd) : null;

    $dokumen = $this->urutkanKueri($dasar()->when($opdAktif, fn ($q) => $q->where('users_id', Samaran::id($opdAktif['nilai'], User::class))))
      ->with('user:id,name')
      ->paginate($this->perHalamanAngka());

    $awal = $dokumen->firstItem() ?? 1;
    $baris = $dokumen->getCollection()->values()->map(function (DokumenPPID $d, int $i) use ($awal) {
      $t = $d->tanggal_publish ? Carbon::parse($d->tanggal_publish)->locale('id') : null;

      return [
        'no'       => $awal + $i,
        'id'       => $d->kodeSamaran(),
        'judul'    => Teks::judul($d->judul),
        'href'     => route('menuPPIDJenisInformasiDetail', [$d->kategori ?: 'informasi-berkala', $d->slug]),
        'opd'      => Teks::judul($d->user?->name) ?: 'Perangkat daerah',
        'kategori' => Ppid::KATEGORI[$d->kategori]['label'] ?? 'Informasi publik',
        'tanggal'  => $t?->translatedFormat('j M Y'),
        'iso'      => $t?->toDateString(),
        'dilihat'  => number_format((int) $d->total_lihat, 0, ',', '.'),
        'diunduh'  => number_format((int) $d->total_unduh, 0, ',', '.'),
        // Unduh langsung hanya bila berkas fisiknya ada (database impor bisa merujuk berkas yang tidak tersalin).
        'unduh'    => Gambar::ada($d->lampiran) ? route('downloadDokumenPPID', $d->kodeSamaran()) : null,
      ];
    });

    $jumlahKategori = DokumenPPID::selectRaw('kategori, COUNT(*) AS jumlah')->groupBy('kategori')->pluck('jumlah', 'kategori');
    $judul = $kategori ? Ppid::KATEGORI[$kategori]['label'] : 'Daftar Informasi Publik';

    return view('livewire.pages.ppid-jenis-informasi', [
      'kategori'       => $kategori,
      'dokumen'        => $dokumen,
      'baris'          => $baris,
      'daftarOpd'      => $daftarOpd,
      'opdAktif'       => $opdAktif,
      'jumlahKategori' => $jumlahKategori,
      'kata'           => trim($this->cari),
      'saringAktif'    => trim($this->cari) !== '' || $opdAktif || $this->saringanTanggalAktif(),
      'bisaReset'      => $this->adaSaringan(),
      'ketTanggal'     => $this->keteranganTanggal(),
    ])->title("$judul · PPID Kota Kendari")
      ->layoutData(['description' => $kategori ? Ppid::KATEGORI[$kategori]['definisi'] : 'Daftar informasi publik PPID Pemerintah Kota Kendari: informasi berkala, serta merta, dan setiap saat.']);
  }
}
