<?php

namespace App\Livewire\Admin;

use App\Admin\Panel;
use App\Models\Aplikasi;
use App\Models\DokumenIPKD;
use App\Models\DokumenPPID;
use App\Models\OPD;
use App\Models\Pejabat;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Support\Porprov;
use Livewire\Attributes\Locked;

/**
 * Dasbor keempat panel: sapaan, angka panel (yang dulu tampil sebagai widget Filament), dan pintasan ke pekerjaan
 * yang paling sering. Pintasan "tambah" membuka form di halaman tujuannya (?tambah=1).
 */
class Dasbor extends Komponen
{
  #[Locked]
  public string $panelKunci = 'admin';

  public function mount(string $panel): void
  {
    $this->panelKunci = Panel::dari($panel)->kunci;
  }

  public function panel(): Panel
  {
    return Panel::dari($this->panelKunci);
  }

  public function render()
  {
    $panel = $this->panel();
    $user = $this->pengguna();

    [$angka, $pintasan, $judulAngka] = match ($panel->kunci) {
      'admin' => $this->portal($panel),
      'ppid' => $this->ppid($panel, $user->role === 'admin-opd' ? $user->id : null, $user->role),
      'ipkd' => $this->ipkd($panel),
      'porprov' => $this->porprov($panel),
    };

    $jam = (int) now('Asia/Makassar')->format('G');

    return view('livewire.admin.dasbor', [
      'p' => $panel,
      'nama' => $user->name,
      'salam' => match (true) {
        $jam >= 4 && $jam < 10 => 'Selamat pagi',
        $jam >= 10 && $jam < 15 => 'Selamat siang',
        $jam >= 15 && $jam < 18 => 'Selamat sore',
        default => 'Selamat malam',
      },
      'tanggal' => now('Asia/Makassar')->locale('id')->translatedFormat('l, j F Y'),
      'angka' => $angka,
      'judulAngka' => $judulAngka,
      'pintasan' => $pintasan,
    ])->title('Dasbor');
  }

  private function portal(Panel $p): array
  {
    return [
      [
        ['label' => 'Pejabat pemerintah', 'ikon' => 'users', 'nilai' => Pejabat::whereNotIn('jabatan_id', [1, 2])->count(), 'ket' => 'Selain wali kota dan wakil', 'url' => $p->rute('pejabat')],
        ['label' => 'Aplikasi Kendarikota', 'ikon' => 'layout-grid', 'nilai' => Aplikasi::count(), 'ket' => 'Aplikasi layanan Kota Kendari', 'url' => $p->rute('aplikasi')],
        ['label' => 'Perangkat daerah', 'ikon' => 'building-2', 'nilai' => OPD::count(), 'ket' => 'OPD Kota Kendari', 'url' => $p->rute('opd')],
      ],
      [
        ['label' => 'Buat pengumuman', 'ket' => 'Pengumuman resmi tampil di beranda dan halaman Pengumuman.', 'ikon' => 'megaphone', 'url' => $p->rute('pengumuman.tambah')],
        ['label' => 'Tambah agenda', 'ket' => 'Kegiatan Pemkot untuk kartu Agenda di beranda.', 'ikon' => 'calendar-days', 'url' => $p->rute('agenda.tambah')],
        ['label' => 'Unggah arsip', 'ket' => 'Dokumen PDF, ZIP, atau RAR untuk halaman Arsip.', 'ikon' => 'archive', 'url' => $p->rute('arsip', ['tambah' => 1])],
        ['label' => 'Slider beranda', 'ket' => 'Ganti foto hero yang menyambut warga di beranda.', 'ikon' => 'images', 'url' => $p->rute('slider')],
        ['label' => 'Video YouTube', 'ket' => 'Pilih video kegiatan yang tampil di beranda.', 'ikon' => 'youtube', 'url' => $p->rute('youtube')],
        ['label' => 'Pengaturan situs', 'ket' => 'Kontak, media sosial, teks berjalan, dan kontak darurat.', 'ikon' => 'settings', 'url' => $p->rute('pengaturan')],
      ],
      'Isi portal',
    ];
  }

  private function ppid(Panel $p, ?int $opd, string $peran): array
  {
    $hitung = fn (string $kategori) => DokumenPPID::where('kategori', $kategori)->when($opd, fn ($q) => $q->where('users_id', $opd))->count();

    $pintasan = [
      ['label' => 'Tambah informasi berkala', 'ket' => 'Dokumen yang wajib diumumkan secara berkala.', 'ikon' => 'clock', 'url' => $p->rute('berkala', ['tambah' => 1])],
      ['label' => 'Tambah informasi serta merta', 'ket' => 'Informasi yang menyangkut hajat hidup orang banyak.', 'ikon' => 'zap', 'url' => $p->rute('serta-merta', ['tambah' => 1])],
      ['label' => 'Tambah informasi setiap saat', 'ket' => 'Informasi yang tersedia kapan pun diminta.', 'ikon' => 'hourglass', 'url' => $p->rute('setiap-saat', ['tambah' => 1])],
    ];

    if ($peran === 'admin-ppid') {
      $menunggu = PermohonanInformasi::where('status', 'Pending')->count();
      $keberatan = PengajuanKeberatan::where('status', 'Pending')->count();

      array_unshift(
        $pintasan,
        ['label' => 'Permohonan informasi', 'ket' => $menunggu ? "{$menunggu} permohonan menunggu konfirmasi." : 'Tidak ada permohonan yang menunggu.', 'ikon' => 'inbox', 'url' => $p->rute('permohonan')],
        ['label' => 'Pengajuan keberatan', 'ket' => $keberatan ? "{$keberatan} keberatan menunggu tindak lanjut." : 'Tidak ada keberatan yang menunggu.', 'ikon' => 'message-square-warning', 'url' => $p->rute('keberatan')],
      );
      $pintasan[] = ['label' => 'Akun OPD', 'ket' => 'Buat dan atur akun OPD pengunggah dokumen.', 'ikon' => 'building', 'url' => $p->rute('opd')];
    }

    return [
      [
        ['label' => 'Informasi berkala', 'ikon' => 'clock', 'nilai' => $hitung('informasi-berkala'), 'ket' => 'Dokumen informasi berkala', 'url' => $p->rute('berkala')],
        ['label' => 'Informasi serta merta', 'ikon' => 'zap', 'nilai' => $hitung('informasi-serta-merta'), 'ket' => 'Dokumen informasi serta merta', 'url' => $p->rute('serta-merta')],
        ['label' => 'Informasi setiap saat', 'ikon' => 'hourglass', 'nilai' => $hitung('informasi-setiap-saat'), 'ket' => 'Dokumen informasi setiap saat', 'url' => $p->rute('setiap-saat')],
      ],
      $pintasan,
      $opd ? 'Dokumen OPD Anda' : 'Dokumen informasi publik',
    ];
  }

  private function ipkd(Panel $p): array
  {
    $angka = DokumenIPKD::whereNotNull('tahun_pelaporan')
      ->selectRaw('tahun_pelaporan, count(*) as jumlah')
      ->groupBy('tahun_pelaporan')
      ->orderByDesc('tahun_pelaporan')
      ->get()
      ->map(fn ($b) => [
        'label' => "Pelaporan {$b->tahun_pelaporan}",
        'ikon' => 'calendar-days',
        'nilai' => (int) $b->jumlah,
        'ket' => "Dokumen IPKD tahun {$b->tahun_pelaporan}",
        'url' => $p->rute('dokumen', ['tahun' => $b->tahun_pelaporan]),
      ])
      ->all();

    return [
      $angka,
      [
        ['label' => 'Unggah dokumen IPKD', 'ket' => 'Tambah dokumen pelaporan beserta lampirannya.', 'ikon' => 'file-up', 'url' => $p->rute('dokumen', ['tambah' => 1])],
        ['label' => 'Lihat halaman IPKD', 'ket' => 'Periksa tampilan dokumen di portal PPID.', 'ikon' => 'external-link', 'url' => route('ppid-ipkd')],
        ['label' => 'Tambah laporan keuangan', 'ket' => 'Ambil dari dokumen IPKD atau unggah berkas laporan sendiri.', 'ikon' => 'landmark', 'url' => $p->rute('laporan-keuangan', ['tambah' => 1])],
        ['label' => 'Lihat halaman Laporan Keuangan', 'ket' => 'Periksa tabel laporan keuangan di portal.', 'ikon' => 'external-link', 'url' => route('laporan-keuangan')],
      ],
      'Dokumen per tahun pelaporan',
    ];
  }

  private function porprov(Panel $p): array
  {
    $ringkasan = Porprov::ringkasan();
    $kendari = $ringkasan['kendari'] ?? null;

    $pintasan = [
      ['label' => 'Perbarui medali Kendari per cabor', 'ket' => 'Salin angka dari rekap Kendari; total di klasemen ikut berubah.', 'ikon' => 'list-ordered', 'url' => $p->rute('medali-kendari')],
      ['label' => 'Perbarui perolehan kab/kota', 'ket' => 'Ketik angka medali kab/kota lain, lalu Simpan.', 'ikon' => 'trophy', 'url' => $p->rute('medali')],
      ['label' => 'Tambah jadwal pertandingan', 'ket' => 'Jadwal atlet Kendari, lalu isi hasilnya setelah bertanding.', 'ikon' => 'calendar-days', 'url' => $p->rute('jadwal', ['tambah' => 1])],
      ['label' => 'Lihat halaman Porprov', 'ket' => 'Periksa klasemen dan jadwal seperti yang dilihat warga.', 'ikon' => 'external-link', 'url' => url('/porprov2026')],
    ];

    return [
      [
        ['label' => 'Peringkat Kota Kendari', 'ikon' => 'trophy', 'nilai' => $kendari['peringkat'] ?? '–', 'ket' => "{$ringkasan['statusLabel']} dari {$ringkasan['jumlahKontingen']} kontingen", 'url' => $p->rute('medali')],
        ['label' => 'Emas', 'ikon' => 'medal', 'nilai' => $kendari['emas'] ?? 0, 'ket' => 'Medali emas Kendari', 'url' => $p->rute('medali-kendari')],
        ['label' => 'Perak', 'ikon' => 'medal', 'nilai' => $kendari['perak'] ?? 0, 'ket' => 'Medali perak Kendari', 'url' => $p->rute('medali-kendari')],
        ['label' => 'Perunggu', 'ikon' => 'medal', 'nilai' => $kendari['perunggu'] ?? 0, 'ket' => 'Medali perunggu Kendari', 'url' => $p->rute('medali-kendari')],
      ],
      $pintasan,
      'Kota Kendari di Porprov XV' . ($ringkasan['diperbarui'] ? " · diperbarui {$ringkasan['diperbarui']}" : ''),
    ];
  }
}
