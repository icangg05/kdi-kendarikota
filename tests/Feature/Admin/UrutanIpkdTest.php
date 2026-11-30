<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Ipkd\Dokumen;
use App\Livewire\Admin\Ipkd\LaporanKeuangan;
use App\Models\DokumenIPKD;
use App\Models\LaporanKeuangan as ModelLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tabel Dokumen IPKD dan Laporan keuangan (panel IPKD): terbaru dulu menurut tanggal disahkan, bukan tahun. Tahun pada
 * data uji sengaja berlawanan dengan tanggal disahkannya; yang belum bertanggal disahkan di akhir.
 */
class UrutanIpkdTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji urutan IPKD', 'email' => uniqid('ipkd') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ipkd']));
  }

  public function test_dokumen_ipkd_terbaru_menurut_tanggal_disahkan(): void
  {
    $kode = 'UrutIpkd' . uniqid();
    DokumenIPKD::create(['judul' => "$kode A", 'tahun_pelaporan' => 2023, 'tgl_disahkan' => '2026-01-10']);
    DokumenIPKD::create(['judul' => "$kode B tanpa tanggal", 'tahun_pelaporan' => 2026, 'tgl_disahkan' => null]);
    DokumenIPKD::create(['judul' => "$kode C", 'tahun_pelaporan' => 2025, 'tgl_disahkan' => '2019-05-01']);
    DokumenIPKD::create(['judul' => "$kode D", 'tahun_pelaporan' => 2024, 'tgl_disahkan' => '2026-01-10']);

    // Tanggal sama (A dan D): tahun pelaporan lebih baru dulu.
    Livewire::test(Dokumen::class)->set('cari', $kode)
      ->assertSeeInOrder(["$kode D", "$kode A", "$kode C", "$kode B tanpa tanggal"]);
  }

  public function test_laporan_keuangan_terbaru_menurut_tanggal_disahkan(): void
  {
    $kode = 'UrutLk' . uniqid();
    ModelLaporan::create(['jenis' => 'lkpd', 'judul' => "$kode A", 'tahun_anggaran' => '2024', 'tgl_disahkan' => '2025-06-01']);
    ModelLaporan::create(['jenis' => 'apbd', 'judul' => "$kode B", 'tahun_anggaran' => '2023', 'tgl_disahkan' => '2026-02-01']);
    ModelLaporan::create(['jenis' => 'lkpd', 'judul' => "$kode C", 'tahun_anggaran' => '2025', 'tgl_disahkan' => '2024-01-01']);

    Livewire::test(LaporanKeuangan::class)->set('cari', $kode)
      ->assertSeeInOrder(["$kode B", "$kode A", "$kode C"]);
  }
}
