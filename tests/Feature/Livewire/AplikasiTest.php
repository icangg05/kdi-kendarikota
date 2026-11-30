<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\SemuaAplikasi;
use App\Models\Aplikasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman Aplikasi Layanan (/aplikasi, dulu /all-sub-domain) dan kartu aplikasinya. */
class AplikasiTest extends TestCase
{
  use DatabaseTransactions;

  public function test_alamat_lama_dialihkan_dan_aplikasi_tampil_15_per_halaman_di_menu_direktori(): void
  {
    $this->get('/all-sub-domain')->assertRedirect('/aplikasi')->assertStatus(301);

    $semua = Aplikasi::count();
    $html = $this->get('/aplikasi')->assertOk()->assertSee('Aplikasi Layanan')->assertSee("$semua")->getContent();
    $this->assertStringNotContainsString('tesktur.jpg', $html);

    // 5 baris × 3 kolom per halaman, paginasi ringkas.
    Livewire::test(SemuaAplikasi::class)->assertViewHas('aplikasi', fn ($p) => $p->perPage() === SemuaAplikasi::PER_HALAMAN && $p->count() === min(15, $semua));
    if ($semua > 15) {
      $this->assertStringContainsString('Navigasi halaman', $html);
    }

    // Menu: entri Direktori di navbar & pil halaman Direktori; tautan footer.
    $this->assertStringContainsString('href="/aplikasi"', $html);
    $this->get('/')->assertSee('Aplikasi Layanan')->assertSee('Video Kegiatan');
  }

  public function test_pencarian_dan_deskripsi_singkat_bukan_alamat_tautan(): void
  {
    $kode = 'Uji' . uniqid();
    Aplikasi::create(['nama' => "$kode Pajak", 'keterangan' => 'Bayar pajak daerah secara daring', 'link' => 'pajak-uji.kendarikota.go.id', 'icon' => '']);
    Aplikasi::create(['nama' => "$kode Lain", 'link' => 'https://lain-uji.example.com', 'icon' => '']);

    Livewire::test(SemuaAplikasi::class)->set('cari', "$kode pajak")
      ->assertSee("$kode Pajak")->assertDontSee("$kode Lain")
      ->assertSee('Bayar pajak daerah secara daring')
      // Tautan tanpa skema dirapikan menjadi https:// (tidak lagi 404 relatif); alamatnya tidak ditampilkan sebagai teks.
      ->assertSeeHtml('href="https://pajak-uji.kendarikota.go.id"')
      ->assertDontSee('lain-uji.example.com');

    Livewire::test(SemuaAplikasi::class)->set('cari', 'tidak-ada-aplikasi-' . $kode)->assertSee('Tidak ada aplikasi yang cocok');
  }

  public function test_tautan_ke_portal_sendiri_dibuka_di_tab_yang_sama(): void
  {
    $ppid = new Aplikasi(['nama' => 'PPID', 'link' => 'https://kendarikota.go.id/ppid?menu=1']);
    $this->assertSame('/ppid?menu=1', $ppid->tautanInternal());

    $luar = new Aplikasi(['nama' => 'Luar', 'link' => 'simper.kendarikota.go.id']);
    $this->assertSame('https://simper.kendarikota.go.id', $luar->tautan());
    $this->assertNull($luar->tautanInternal());
  }
}
