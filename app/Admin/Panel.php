<?php

namespace App\Admin;

use App\Models\DokumenPPID;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Models\PesanKontak;
use App\Models\User;
use Closure;
use InvalidArgumentException;

/**
 * Registri keempat panel admin (/admin, /admin-ppid, /admin-ipkd, /admin-porprov): identitas (nama, aksen serif di
 * merek & login, ilustrasi login), siapa yang boleh masuk, dan menu sidebar. Rutenya di routes/admin.php, tampilannya
 * di resources/views/layouts/admin.blade.php dan resources/css/admin.css.
 *
 * Nama rute: "{kunci}.{halaman}", mis. admin.pengumuman, ppid.permohonan, porprov.medali.
 */
final class Panel
{
  /**
   * Peran yang boleh masuk tiap panel. Tiap akun hanya masuk panelnya sendiri, termasuk admin Diskominfo: ia mengelola
   * akun panel lain dari /admin/akun-admin (App\Livewire\Admin\Portal\AkunAdmin), bukan masuk ke panelnya.
   */
  private const PERAN = [
    'admin'   => ['admin-kendarikota'],
    'ppid'    => ['admin-ppid', 'admin-opd'],
    'ipkd'    => ['admin-ipkd'],
    'porprov' => ['admin-porprov'],
  ];

  /** Nama peran untuk tampilan (kaki sidebar, daftar akun admin). */
  public const LABEL_PERAN = [
    'admin-kendarikota' => 'Admin Diskominfo',
    'admin-ppid' => 'Admin PPID',
    'admin-opd' => 'Admin OPD',
    'admin-ipkd' => 'Admin IPKD',
    'admin-porprov' => 'Petugas Porprov',
  ];

  private const IDENTITAS = [
    'admin' => [
      'awalan' => 'admin',
      'nama' => 'Admin Portal',
      'aksen' => 'Portal Kota',
      'keterangan' => 'Kelola berita, pengumuman, agenda, dokumen, dan direktori kendarikota.go.id.',
      'fokus' => '40% 50%',
    ],
    'ppid' => [
      'awalan' => 'admin-ppid',
      'nama' => 'Admin PPID',
      'aksen' => 'PPID',
      'keterangan' => 'Kelola informasi publik, lalu jawab permohonan dan keberatan warga tepat waktu.',
      'fokus' => '15% 50%',
    ],
    'ipkd' => [
      'awalan' => 'admin-ipkd',
      'nama' => 'Admin IPKD',
      'aksen' => 'Dokumen IPKD',
      'keterangan' => 'Unggah dan perbarui dokumen pelaporan IPKD serta laporan keuangan Pemerintah Kota Kendari per tahun.',
      'fokus' => '30% 50%',
    ],
    'porprov' => [
      'awalan' => 'admin-porprov',
      'nama' => 'Admin Porprov',
      'aksen' => 'Porprov XV 2026',
      'keterangan' => 'Perbarui jadwal, hasil pertandingan, dan perolehan medali kontingen Kota Kendari.',
      'fokus' => '50% 60%',
    ],
  ];

  private function __construct(
    public readonly string $kunci,
    public readonly string $awalan,
    public readonly string $nama,
    public readonly string $aksen,
    public readonly string $keterangan,
    public readonly string $fokus,
  ) {}

  public static function dari(string $kunci): self
  {
    $data = self::IDENTITAS[$kunci] ?? throw new InvalidArgumentException("Panel [$kunci] tidak dikenal.");

    return new self($kunci, ...$data);
  }

  /** @return list<self> */
  public static function semua(): array
  {
    return array_map(self::dari(...), array_keys(self::IDENTITAS));
  }

  /** Panel halaman yang sedang dibuka (dipasang oleh middleware dan komponen admin). */
  public static function aktif(): ?self
  {
    return app()->bound(self::class) ? app(self::class) : null;
  }

  /** Panel tempat akun berperan ini masuk (mis. admin-opd -> ppid). */
  public static function untukPeran(string $peran): ?self
  {
    foreach (self::PERAN as $kunci => $daftar) {
      if (in_array($peran, $daftar, true)) {
        return self::dari($kunci);
      }
    }

    return null;
  }

  /**
   * Tujuan akun yang sudah login tetapi membuka panel lain: dasbor panelnya sendiri, dengan toast penjelasan
   * (mis. petugas Porprov membuka /admin diarahkan ke /admin-porprov). Null bila perannya tidak punya panel.
   */
  public static function arahkanKePanelSendiri(User $user): ?string
  {
    $milik = self::untukPeran((string) $user->role);
    if (! $milik) {
      return null;
    }
    session()->flash('toast', ['pesan' => "Akun Anda hanya bisa membuka {$milik->nama}, jadi diarahkan ke dasbornya.", 'jenis' => 'galat']);

    return $milik->rute('dasbor');
  }

  public static function labelPeran(string $peran): string
  {
    return self::LABEL_PERAN[$peran] ?? $peran;
  }

  public function bolehMasuk(?User $user): bool
  {
    return $user !== null && in_array($user->role, self::PERAN[$this->kunci], true);
  }

  public function rute(string $halaman, mixed $parameter = []): string
  {
    return route("{$this->kunci}.{$halaman}", $parameter);
  }

  /**
   * Menu sidebar untuk pengguna ini: [judul grup (null = tanpa judul) => [item]]. Item: label, ikon (lucide), rute,
   * aktif (pola nama rute), dan opsional lencana (angka di kanan).
   *
   * Grup panel Portal mengikuti navbar situs publik (config/menu.php, components/public/navbar): Profil, Direktori
   * (Aplikasi Layanan + kategori lokasi), Event (Agenda, Pengumuman, Video), lalu halaman dokumen; isi khusus beranda
   * di grup Beranda. Setiap panel ditutup grup Akun (kelola akun lain bila boleh, lalu Profil saya).
   *
   * @return array<string, list<array{label:string, ikon:string, rute:string, aktif:string, lencana?:int}>>
   */
  public function menu(User $user): array
  {
    $grup = match ($this->kunci) {
      'admin' => [
        '' => [
          $this->item('Dasbor', 'layout-dashboard', 'dasbor'),
        ],
        'Beranda' => [
          $this->item('Slider beranda', 'images', 'slider'),
          $this->item('Popup beranda', 'app-window', 'popup'),
          $this->item('Kota dalam angka', 'trending-up', 'indikator'),
          $this->item('Infografis', 'chart-column', 'infografis'),
          $this->item('Twibbon', 'sparkles', 'twibbon'),
        ],
        'Profil kota' => [
          $this->item('Sejarah & visi misi', 'book-open', 'halaman', 'halaman*'),
          $this->item('Wali kota & pejabat', 'users', 'pejabat', 'pejabat*'),
          $this->item('Daftar jabatan', 'briefcase', 'jabatan'),
          $this->item('Perangkat daerah', 'building-2', 'opd', 'opd*'),
          $this->item('Ruang lingkup', 'scroll-text', 'ruang-lingkup'),
          $this->item('Demografi', 'map', 'demografi', 'demografi*'),
        ],
        'Direktori' => [
          $this->item('Aplikasi layanan', 'layout-grid', 'aplikasi'),
          $this->item('Kategori & lokasi', 'map-pinned', 'direktori', 'direktori*'),
        ],
        'Event' => [
          $this->item('Agenda', 'calendar-days', 'agenda', 'agenda*'),
          $this->item('Pengumuman', 'megaphone', 'pengumuman', 'pengumuman*'),
          $this->item('Video YouTube', 'youtube', 'youtube'),
        ],
        'Dokumen' => [
          $this->item('Arsip', 'archive', 'arsip'),
          $this->item('Peraturan daerah', 'scale', 'perda'),
          $this->item('Statistik', 'chart-pie', 'statistik'),
        ],
        'Situs' => [
          $this->item('Pesan masuk', 'inbox', 'pesan', lencana: fn () => PesanKontak::belumDibaca()),
          $this->item('Pengaturan', 'settings', 'pengaturan'),
          $this->item('Cadangan database', 'database', 'cadangan'),
        ],
        'Akun' => [
          $this->item('Akun admin', 'users', 'akun'),
          $this->item('Profil saya', 'user-cog', 'profil'),
        ],
      ],
      'ppid' => [
        '' => [
          $this->item('Dasbor', 'layout-dashboard', 'dasbor'),
          $this->item('Tentang PPID', 'library', 'tentang', 'tentang*', peran: ['admin-ppid']),
        ],
        'Informasi publik' => [
          $this->item('Berkala', 'clock', 'berkala', lencana: fn () => $this->jumlahDokumen($user, 'informasi-berkala')),
          $this->item('Serta merta', 'zap', 'serta-merta', lencana: fn () => $this->jumlahDokumen($user, 'informasi-serta-merta')),
          $this->item('Setiap saat', 'hourglass', 'setiap-saat', lencana: fn () => $this->jumlahDokumen($user, 'informasi-setiap-saat')),
        ],
        'Permohonan & keberatan' => [
          $this->item('Permohonan informasi', 'inbox', 'permohonan', 'permohonan*', peran: ['admin-ppid'],
            lencana: fn () => PermohonanInformasi::where('status', 'Pending')->count()),
          $this->item('Pengajuan keberatan', 'message-square-warning', 'keberatan', 'keberatan*', peran: ['admin-ppid'],
            lencana: fn () => PengajuanKeberatan::where('status', 'Pending')->count()),
        ],
        'Akun' => [
          $this->item('Akun OPD', 'building', 'opd', peran: ['admin-ppid']),
          $this->item('Profil saya', 'user-cog', 'profil'),
        ],
      ],
      'ipkd' => [
        '' => [
          $this->item('Dasbor', 'layout-dashboard', 'dasbor'),
          $this->item('Dokumen IPKD', 'files', 'dokumen'),
          $this->item('Laporan Keuangan', 'landmark', 'laporan-keuangan'),
        ],
        'Akun' => [
          $this->item('Profil saya', 'user-cog', 'profil'),
        ],
      ],
      'porprov' => [
        '' => [
          $this->item('Dasbor', 'layout-dashboard', 'dasbor'),
          $this->item('Perolehan medali', 'trophy', 'medali'),
          $this->item('Medali Kendari per cabor', 'list-ordered', 'medali-kendari'),
          $this->item('Jadwal & hasil', 'calendar-days', 'jadwal'),
        ],
        'Akun' => [
          $this->item('Profil saya', 'user-cog', 'profil'),
        ],
      ],
    };

    $menu = [];

    foreach ($grup as $judul => $item) {
      $item = array_values(array_filter($item, fn (array $i) => $i['peran'] === null || in_array($user->role, $i['peran'], true)));

      if ($item === []) {
        continue;
      }

      $menu[$judul] = array_map(function (array $i) {
        $lencana = $i['lencana'] instanceof Closure ? (int) ($i['lencana'])() : 0;
        unset($i['peran'], $i['lencana']);

        return $lencana > 0 ? $i + ['lencana' => $lencana] : $i;
      }, $item);
    }

    return $menu;
  }

  private function item(string $label, string $ikon, string $halaman, ?string $aktif = null, ?array $peran = null, ?Closure $lencana = null): array
  {
    return [
      'label' => $label,
      'ikon' => $ikon,
      'rute' => $this->rute($halaman),
      'aktif' => "{$this->kunci}." . ($aktif ?? $halaman),
      'peran' => $peran,
      'lencana' => $lencana,
    ];
  }

  private function jumlahDokumen(User $user, string $kategori): int
  {
    return DokumenPPID::where('kategori', $kategori)
      ->when($user->role === 'admin-opd', fn ($q) => $q->where('users_id', $user->id))
      ->count();
  }
}
