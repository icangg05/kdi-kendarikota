<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\Ipkd;
use App\Livewire\Pages\LaporanKeuangan;
use App\Livewire\Pages\PpidJenisInformasi;
use App\Models\DokumenIPKD;
use App\Models\LaporanKeuangan as ModelLaporan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Tombol Reset di tabel publik (Laporan Keuangan, Daftar Informasi Publik PPID, IPKD): muncul saat ada urutan kolom,
 *  pencarian, atau saringan; membersihkan semuanya, jumlah baris per halaman tetap. */
class ResetSaringanPublikTest extends TestCase
{
  use DatabaseTransactions;

  private const TOMBOL = 'wire:click="hapusSaringan"';

  public function test_informasi_publik_urutan_saja_memunculkan_reset_dan_semua_saringan_dibersihkan(): void
  {
    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'informasi-berkala'])
      ->assertDontSeeHtml(self::TOMBOL)
      ->call('urutkan', 'judul')
      ->assertSet('urut', 'judul')
      ->assertSeeHtml(self::TOMBOL)
      // Hanya urutan: halaman kosong tidak disebut "tidak cocok dengan saringan".
      ->assertViewHas('saringAktif', false)
      ->set('cari', 'laporan')->set('opd', 'bukan-opd')->set('dari', '2024-01-01')->set('sampai', '2024-12-31')->set('perHalaman', '50')
      ->call('hapusSaringan')
      ->assertSet('urut', '')->assertSet('arah', '')->assertSet('cari', '')->assertSet('opd', '')->assertSet('dari', '')->assertSet('sampai', '')
      ->assertSet('perHalaman', '50')
      ->assertDontSeeHtml(self::TOMBOL);
  }

  public function test_laporan_keuangan_reset_membersihkan_urutan_cari_tanggal_dan_tahun(): void
  {
    ModelLaporan::create(['jenis' => 'lkpd', 'judul' => 'LKPD Uji', 'tahun_anggaran' => 2099]);
    ModelLaporan::create(['jenis' => 'apbd', 'judul' => 'APBD Uji', 'tahun_anggaran' => 2098]);

    $komponen = Livewire::test(LaporanKeuangan::class)->assertSet('tahun', '2099')->assertDontSeeHtml(self::TOMBOL);

    // Tahun lain = saringan aktif: tombol muncul, Reset kembali ke tahun bawaan.
    $komponen->set('tahun', '2098')->assertSeeHtml(self::TOMBOL)
      ->call('hapusSaringan')->assertSet('tahun', '2099')->assertDontSeeHtml(self::TOMBOL);

    $komponen->call('urutkan', 'diunduh')
      ->assertSeeHtml(self::TOMBOL)
      ->set('cari', 'apbd')->set('dari', '2024-01-01')->set('tahun', '2098')
      ->call('hapusSaringan')
      ->assertSet('urut', '')->assertSet('arah', '')->assertSet('cari', '')->assertSet('dari', '')->assertSet('tahun', '2099')
      ->assertDontSeeHtml(self::TOMBOL);

    // Dibuka langsung di tahun lain (/laporan-keuangan/2098): saringan tahun aktif sejak awal.
    Livewire::test(LaporanKeuangan::class, ['tahun' => '2098'])->assertSeeHtml(self::TOMBOL);
  }

  public function test_laporan_keuangan_saringan_jenis(): void
  {
    ModelLaporan::create(['jenis' => 'lkpd', 'judul' => 'LKPD Uji 2099', 'tahun_anggaran' => 2099]);
    ModelLaporan::create(['jenis' => 'apbd', 'judul' => 'APBD Uji 2099', 'tahun_anggaran' => 2099]);
    ModelLaporan::create(['jenis' => 'bumd', 'judul' => 'BUMD Uji 2098', 'tahun_anggaran' => 2098]);

    $komponen = Livewire::test(LaporanKeuangan::class)->assertSet('tahun', '2099')
      // Pilihan jenis hanya yang ada di tahun aktif, label ringkas + jumlah.
      ->assertViewHas('daftarJenis', fn ($d) => $d->pluck('nilai')->all() === ['lkpd', 'apbd'] && $d->firstWhere('nilai', 'apbd')['label'] === 'APBD')
      ->set('jenis', 'apbd')
      ->assertSee('APBD Uji 2099')->assertDontSee('LKPD Uji 2099')
      ->assertSee('jenis APBD')
      ->assertSeeHtml(self::TOMBOL)
      ->assertViewHas('saringAktif', true);

    // Nilai jenis tak dikenal diabaikan.
    $komponen->set('jenis', 'bukan-jenis')->assertSet('jenis', '');

    // Ganti tahun: jenis yang tidak ada di tahun itu dilepas.
    $komponen->set('jenis', 'apbd')->set('tahun', '2098')->assertSet('jenis', '')->assertSee('BUMD Uji 2098');

    // Reset ikut membersihkan jenis.
    $komponen->set('tahun', '2099')->set('jenis', 'lkpd')->call('hapusSaringan')->assertSet('jenis', '')->assertSet('tahun', '2099');
  }

  public function test_ipkd_reset_membersihkan_urutan_saringan_dan_tahun(): void
  {
    DokumenIPKD::create(['judul' => 'IPKD Uji Baru', 'tahun_pelaporan' => 2099]);
    DokumenIPKD::create(['judul' => 'IPKD Uji Lama', 'tahun_pelaporan' => 2098]);

    Livewire::test(Ipkd::class)->assertSet('tahun', '2099')
      ->set('tahun', '2098')->assertSeeHtml(self::TOMBOL)
      ->call('hapusSaringan')->assertSet('tahun', '2099')->assertDontSeeHtml(self::TOMBOL);

    Livewire::test(Ipkd::class)
      ->assertDontSeeHtml(self::TOMBOL)
      ->call('urutkan', 'judul')->call('urutkan', 'judul')
      ->assertSet('arah', 'desc')
      ->assertSeeHtml(self::TOMBOL)
      ->set('sampai', '2025-06-30')
      ->call('hapusSaringan')
      ->assertSet('urut', '')->assertSet('arah', '')->assertSet('sampai', '')
      ->assertDontSeeHtml(self::TOMBOL);
  }
}
