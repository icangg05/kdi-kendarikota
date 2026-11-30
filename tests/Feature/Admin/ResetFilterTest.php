<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Ipkd\LaporanKeuangan;
use App\Livewire\Admin\Porprov\Jadwal;
use App\Livewire\Admin\Portal\Arsip;
use App\Livewire\Admin\Ppid\Permohonan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Tombol Reset di bilah alat tabel admin: muncul saat ada urutan/pencarian/saringan, membersihkan semuanya. */
class ResetFilterTest extends TestCase
{
  use DatabaseTransactions;

  private const TOMBOL = 'wire:click="resetFilter"';

  private function masuk(string $role): void
  {
    $this->actingAs(User::create(['name' => "Uji $role", 'email' => uniqid($role) . '@uji.test', 'password' => 'rahasia123', 'role' => $role]));
  }

  public function test_portal_urut_kolom_memunculkan_reset_yang_membersihkan_cari_dan_urutan(): void
  {
    $this->masuk('admin-kendarikota');

    Livewire::test(Arsip::class)
      ->assertDontSeeHtml(self::TOMBOL)
      ->call('urutkan', 'judul')
      ->assertSet('urut', 'judul')->assertSet('arah', 'asc')
      ->assertSeeHtml(self::TOMBOL)
      ->set('cari', 'ssh')
      ->call('gotoPage', 2)
      ->call('resetFilter')
      ->assertSet('urut', '')->assertSet('arah', '')->assertSet('cari', '')
      ->assertSet('paginators.page', 1)
      ->assertDontSeeHtml(self::TOMBOL);
  }

  public function test_ipkd_laporan_keuangan_saringan_tahun_dan_jenis_ikut_dibersihkan(): void
  {
    $this->masuk('admin-ipkd');

    Livewire::test(LaporanKeuangan::class)
      ->assertDontSeeHtml(self::TOMBOL)
      ->set('saringTahun', '2025')
      ->assertSeeHtml(self::TOMBOL)
      ->set('saringJenis', 'lkpd')
      ->call('urutkan', 'tahun')
      ->call('resetFilter')
      ->assertSet('saringTahun', '')->assertSet('saringJenis', '')->assertSet('urut', '')->assertSet('arah', '')
      ->assertDontSeeHtml(self::TOMBOL);
  }

  public function test_ppid_permohonan_saringan_status_ikut_dibersihkan(): void
  {
    $this->masuk('admin-ppid');

    Livewire::test(Permohonan::class)
      ->set('saringStatus', 'Pending')
      ->assertSeeHtml(self::TOMBOL)
      ->call('urutkan', 'tanggal')
      ->call('resetFilter')
      ->assertSet('saringStatus', '')->assertSet('urut', '')
      ->assertDontSeeHtml(self::TOMBOL);
  }

  public function test_porprov_jadwal_memakai_reset_yang_sama(): void
  {
    $this->masuk('admin-porprov');

    Livewire::test(Jadwal::class)
      ->set('saringCabor', 'Atletik')
      ->set('saringTanggal', '2026-12-06')
      ->assertSeeHtml(self::TOMBOL)
      ->assertDontSee('Hapus saringan')
      ->call('resetFilter')
      ->assertSet('saringCabor', '')->assertSet('saringTanggal', '')->assertSet('saringStatus', '')
      ->assertDontSeeHtml(self::TOMBOL);
  }
}
