<?php

namespace App\Livewire\Pages;

use App\Models\DokumenPPID;
use App\Models\PermohonanInformasi;
use App\Support\Menu;
use App\Support\Ppid as DataPpid;
use Livewire\Component;

/**
 * Hub Layanan Informasi Publik (PPID): cari dokumen publik, tiga tugas warga (minta informasi, lacak status, ajukan
 * keberatan), alur & janji layanan, dan kartu statistik PPID. Profil PPID, daftar informasi, lacak status, dan IPKD
 * punya halaman sendiri; tautan lama /ppid?menu=... dialihkan ke halaman barunya.
 */
class Ppid extends Component
{
  /** Tab lama (?menu=) -> halaman baru. Tab profil dinamis (id angka) -> bagiannya di /ppid/profil. */
  public const MENU_LAMA = [
    'daftar-informasi'               => '/ppid/daftar-informasi',
    'permohonan-informasi'           => '/ppid/form-permohonan',
    'cek-permohonan'                 => '/ppid/lacak-status',
    'pengajuan-keberatan'            => '/ppid/form-pengajuan',
    'cek-status-pengajuan-keberatan' => '/ppid/lacak-status?jenis=keberatan',
    'ipkd'                           => '/ppid/ipkd',
  ];

  public function mount(): void
  {
    $menu = (string) request()->query('menu', '');

    if ($menu !== '') {
      $tujuan = self::MENU_LAMA[$menu] ?? (ctype_digit($menu) ? '/ppid/profil#bagian-' . $menu : null);
      if ($tujuan) {
        $this->redirect($tujuan);
      }
    }
  }

  public function render()
  {
    $dokumen = DokumenPPID::selectRaw('kategori, COUNT(*) AS jumlah, COALESCE(SUM(total_lihat), 0) AS lihat, COALESCE(SUM(total_unduh), 0) AS unduh')
      ->groupBy('kategori')->get()->keyBy('kategori');

    $permohonan = PermohonanInformasi::selectRaw("
        COUNT(*) AS total,
        SUM(status = 'Disetujui') AS disetujui,
        SUM(status = 'Ditolak') AS ditolak
      ")->first();

    $deskripsi = Menu::deskripsi('/ppid');

    return view('livewire.pages.ppid', [
      'kategori'   => collect(DataPpid::KATEGORI)->map(fn ($k, $slug) => [...$k, 'slug' => $slug, 'jumlah' => (int) ($dokumen[$slug]->jumlah ?? 0)]),
      'totalDokumen' => (int) $dokumen->sum('jumlah'),
      'totalLihat'   => (int) $dokumen->sum('lihat'),
      'totalUnduh'   => (int) $dokumen->sum('unduh'),
      'permohonan'   => $permohonan,
      // Keterangan hero dua baris, selaras dengan sub-menu PPID lainnya.
      'keterangan'   => 'Cari dan unduh dokumen informasi publik, ajukan permohonan informasi, lacak statusnya dengan NIK, atau sampaikan keberatan kepada PPID Pemerintah Kota Kendari.',
    ])->title('Layanan Informasi Publik · PPID Kota Kendari')->layoutData(['description' => $deskripsi]);
  }

  /** Nama berkas lampiran tanpa folder, ekstensi, dan akhiran _YYYYMMDD_HHMMSS. */
  public static function namaBerkas(string $path): string
  {
    $nama = pathinfo($path, PATHINFO_FILENAME);
    $nama = preg_replace('/_\d{8}_\d{6}$/', '', $nama);

    return str_replace('_', ' ', $nama);
  }
}
