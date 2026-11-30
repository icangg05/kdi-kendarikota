<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Ppid\AkunOpd;
use App\Models\DokumenPPID;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Akun OPD (panel PPID): aksi ikon selebar kartu di ponsel, dan jumlah dokumen yang bisa diklik untuk membuka daftar
 * dokumen OPD itu (terbaru dulu) dengan tautan berkasnya.
 */
class AkunOpdDokumenTest extends TestCase
{
  use DatabaseTransactions;

  private User $adminPpid;

  protected function setUp(): void
  {
    parent::setUp();
    $this->adminPpid = User::create(['name' => 'Uji admin PPID', 'email' => uniqid('ppid') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ppid']);
    $this->actingAs($this->adminPpid);
  }

  private function opd(string $nama): User
  {
    return User::create(['name' => $nama, 'email' => uniqid('opd') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-opd']);
  }

  public function test_jumlah_dokumen_membuka_daftar_berkas_opd(): void
  {
    $kode = 'OpdUji' . uniqid();
    $opd = $this->opd("$kode Dinas Satu");
    $kosong = $this->opd("$kode Dinas Dua");
    $lama = DokumenPPID::create(['kategori' => 'informasi-setiap-saat', 'judul' => "$kode dokumen lama tanpa berkas", 'slug' => 'opd-' . uniqid(), 'tanggal_publish' => '2020-02-02', 'users_id' => $opd->id]);
    $baru = DokumenPPID::create(['kategori' => 'informasi-berkala', 'judul' => "$kode dokumen terbaru", 'slug' => 'opd-' . uniqid(), 'tanggal_publish' => '2026-03-01', 'users_id' => $opd->id, 'lampiran' => 'dokumen-ppid/uji-opd.pdf']);

    $komponen = Livewire::test(AkunOpd::class)->set('cari', $kode)
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--akun adm-tabel--opd')
      ->assertSeeHtml('<span class="adm-aksi__teks">Atur ulang sandi</span>')
      ->assertSeeHtml('wire:click="lihatDokumen(' . $opd->id . ')"')
      ->assertSee('2 dokumen')
      ->assertDontSeeHtml('wire:click="lihatDokumen(' . $kosong->id . ')"')
      ->assertDontSee($baru->judul);

    $komponen->call('lihatDokumen', $opd->id)
      ->assertSet('lihatId', $opd->id)
      ->assertSeeInOrder(["$kode Dinas Satu", $baru->judul, 'Informasi Berkala', '1 Mar 2026', $lama->judul, 'Informasi Setiap Saat', 'Tanpa berkas'])
      ->assertSeeHtml('href="' . Storage::disk('public')->url($baru->lampiran) . '"');

    $komponen->call('tutupDokumen')->assertSet('lihatId', null)->assertDontSee($baru->judul);
  }

  public function test_daftar_dokumen_di_modal_25_per_halaman(): void
  {
    $kode = 'OpdHal' . uniqid();
    $opd = $this->opd("$kode Dinas Banyak");
    // 27 dokumen: hari ke-1 (terlama) s.d. ke-27 (terbaru); halaman 2 berisi dua yang terlama.
    foreach (range(1, 27) as $i) {
      DokumenPPID::create(['kategori' => 'informasi-berkala', 'judul' => sprintf('%s nomor %02d', $kode, $i), 'slug' => 'hal-' . uniqid(), 'tanggal_publish' => sprintf('2025-01-%02d', $i), 'users_id' => $opd->id]);
    }
    $halaman = AkunOpd::HALAMAN_DOKUMEN;

    $komponen = Livewire::test(AkunOpd::class)->set('cari', $kode)->call('lihatDokumen', $opd->id)
      ->assertViewHas('dokumenLihat', fn ($p) => $p->total() === 27 && $p->count() === 25 && $p->currentPage() === 1)
      ->assertSee("$kode nomor 27")->assertSee("$kode nomor 03")->assertDontSee("$kode nomor 02")
      ->assertSee('27 dokumen diunggah OPD ini')
      ->assertSeeHtml("gotoPage(2, &#039;$halaman&#039;)");

    $komponen->call('gotoPage', 2, $halaman)
      ->assertViewHas('dokumenLihat', fn ($p) => $p->currentPage() === 2 && $p->count() === 2)
      ->assertSee("$kode nomor 02")->assertSee("$kode nomor 01")->assertDontSee("$kode nomor 03")
      // Halaman tabel akun tidak ikut berganti.
      ->assertSet('paginators.page', 1);

    // Ditutup lalu dibuka lagi: kembali ke halaman 1.
    $komponen->call('tutupDokumen')->call('lihatDokumen', $opd->id)
      ->assertViewHas('dokumenLihat', fn ($p) => $p->currentPage() === 1);
  }

  public function test_daftar_dokumen_hanya_untuk_akun_opd(): void
  {
    Livewire::test(AkunOpd::class)->call('lihatDokumen', $this->adminPpid->id)->assertStatus(404);
  }
}
