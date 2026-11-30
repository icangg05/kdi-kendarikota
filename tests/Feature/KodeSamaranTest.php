<?php

namespace Tests\Feature;

use App\Models\DokumenIPKD;
use App\Models\Lokasi;
use App\Models\Twibbon;
use App\Support\Samaran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

/** Kode samaran 6 karakter pengganti ID di URL & HTML publik (App\Support\Samaran, App\Models\Concerns\KodeSamaran). */
class KodeSamaranTest extends TestCase
{
  use DatabaseTransactions;

  public function test_kode_enam_karakter_bolak_balik_dan_berbeda_per_jenis(): void
  {
    // Kunci tetap di config/samaran.php (bukan APP_KEY), jadi kode sama di lokal & server dan tidak ikut berubah bila
    // APP_KEY diganti.
    $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) config('samaran.kunci'));

    foreach ([1, 2, 3, 100, 999999, (1 << 34) - 1] as $id) {
      $kode = Samaran::kode($id, 'uji');
      $this->assertMatchesRegularExpression('/^[0-9A-Za-z]{6}$/', $kode);
      $this->assertSame($id, Samaran::id($kode, 'uji'));
    }

    // Tidak berurutan dan berbeda per jenis data.
    $this->assertNotSame(Samaran::kode(5, 'a'), Samaran::kode(5, 'b'));
    $this->assertNotEquals(1, levenshtein(Samaran::kode(5, 'a'), Samaran::kode(6, 'a')));

    // Bentuk tidak sah ditolak.
    foreach ([null, '', '5', '12345', 'abcdefg', 'abc-12', 'zzzzzz'] as $salah) {
      $this->assertNull(Samaran::id($salah, 'uji'), (string) $salah);
    }

    $this->expectException(InvalidArgumentException::class);
    Samaran::kode(0);
  }

  public function test_detail_dan_unduhan_ipkd_memakai_kode_dan_tautan_lama_dialihkan(): void
  {
    Storage::fake('public');
    Storage::disk('public')->put('ipkd/uji.pdf', '%PDF-1.4 uji');
    $dok = DokumenIPKD::create(['judul' => 'IPKD Uji ' . uniqid(), 'tahun_pelaporan' => 2025, 'tgl_publish' => now(), 'lampiran' => 'ipkd/uji.pdf']);
    $kode = $dok->kodeSamaran();

    $this->get('/ppid/ipkd/show/' . $kode)->assertOk()->assertSee($dok->judul)
      ->assertSee('/ppid/ipkd/download/' . $kode, false)
      ->assertDontSee('/ppid/ipkd/show/' . $dok->id, false)
      ->assertDontSee('&quot;mdl&quot;', false);

    $this->get('/ppid/ipkd/show/' . $dok->id)->assertStatus(301)->assertRedirect('/ppid/ipkd/show/' . $kode);
    $this->get('/ppid/ipkd/download/' . $dok->id)->assertStatus(301)->assertRedirect('/ppid/ipkd/download/' . $kode);
    $this->get('/ppid/ipkd/download/' . $kode)->assertOk()->assertDownload();
    $this->get('/ppid/ipkd/show/zzzzzz')->assertNotFound();
    $this->get('/ppid/ipkd/show/999999999')->assertNotFound();

    // Daftar IPKD menaut ke kode, bukan ID.
    $this->get('/ppid/ipkd/pelaporan/2025')->assertOk()->assertSee('/ppid/ipkd/show/' . $kode, false);
  }

  public function test_lokasi_direktori_dan_twibbon_memakai_kode(): void
  {
    $lokasi = Lokasi::with('direktori')->first();
    if ($lokasi?->direktori) {
      $alamat = '/direktori/' . $lokasi->direktori->slug . '/';
      $this->get('/direktori/' . $lokasi->direktori->slug)->assertOk()->assertSee($alamat . $lokasi->kodeSamaran(), false)->assertDontSee($alamat . $lokasi->id . '"', false);
      $this->get($alamat . $lokasi->kodeSamaran())->assertOk()->assertSee($lokasi->nama);
      $this->get($alamat . $lokasi->id)->assertStatus(301)->assertRedirect($alamat . $lokasi->kodeSamaran());
    }

    $twibbon = Twibbon::first();
    if ($twibbon) {
      $this->get('/all-twibbon?twibbon=' . $twibbon->kodeSamaran())->assertOk();
    }
    $this->assertTrue(true);
  }
}
