<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\DaftarTwibbon;
use App\Models\Twibbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman Twibbon (/all-twibbon) dengan satu generator; halaman detail /twibbon/{id} sudah dihapus (dialihkan). */
class TwibbonTest extends TestCase
{
  use DatabaseTransactions;

  private function bingkai(array $isi = []): Twibbon
  {
    Storage::fake('public');
    Storage::disk('public')->put('twibbon/uji/bingkai.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

    return Twibbon::create($isi + [
      'title' => 'Bingkai Uji ' . uniqid(), 'img' => 'twibbon/uji/bingkai.png',
      'deskripsi' => '<p>Gunakan Tagar <strong>#ujikendari</strong> dan <strong>#kendaribergerak</strong> pada Instagram</p>',
      'slogan' => '"Bergerak Bersama"',
    ]);
  }

  public function test_halaman_detail_lama_dialihkan_ke_generator_di_daftar(): void
  {
    // Alamat lama /twibbon/{id} dialihkan ke generator dengan kode samaran (bukan ID); ID tak dikenal ke daftar saja.
    $t = $this->bingkai();
    $this->get('/twibbon/' . $t->id)->assertRedirect('/all-twibbon?twibbon=' . $t->kodeSamaran())->assertStatus(301);
    $this->get('/twibbon/999999999')->assertRedirect('/all-twibbon')->assertStatus(301);
    $this->get('/all-twibbon')->assertOk()->assertSee('Twibbon')->assertSee('Kota Kendari')->assertDontSee('tesktur.jpg');
  }

  public function test_tautan_langsung_membuka_bingkai_dan_data_generator_dirapikan(): void
  {
    $t = $this->bingkai();

    $data = $t->dataGenerator();
    $this->assertTrue($data['tersedia']);
    $this->assertSame('/storage/twibbon/uji/bingkai.png', $data['bingkai']);
    $this->assertSame(['#ujikendari', '#kendaribergerak'], $data['tagar']);
    $this->assertSame('Bergerak Bersama', $data['tagline']);
    $this->assertSame('', (new Twibbon(['slogan' => '-']))->taglineRapi());
    // Data lama: tanda kutip miring rusak menjadi U+FFFD (kolom latin1); dibersihkan saat tampil.
    $this->assertSame('Bangkit Bersama', (new Twibbon(['slogan' => "\u{FFFD}Bangkit Bersama\u{FFFD}"]))->taglineRapi());

    // Data generator membawa kode samaran, bukan ID database.
    $this->assertSame($t->kodeSamaran(), $data['kode']);
    $this->assertArrayNotHasKey('id', $data);

    Livewire::withQueryParams(['twibbon' => $t->kodeSamaran()])->test(DaftarTwibbon::class)
      ->assertSet('awal.kode', $t->kodeSamaran())->assertSet('awal.judul', $t->title);

    $this->get('/all-twibbon?twibbon=' . $t->kodeSamaran())->assertOk()->assertSee($t->title . ' · Twibbon Kota Kendari', false);
    // ?twibbon=ID angka dari tautan lama dialihkan ke kodenya.
    $this->get('/all-twibbon?twibbon=' . $t->id)->assertRedirect('/all-twibbon?twibbon=' . $t->kodeSamaran())->assertStatus(301);
  }

  public function test_bingkai_tanpa_berkas_tidak_bisa_dibuat_dan_daftar_12_per_halaman(): void
  {
    $hilang = Twibbon::create(['title' => 'Tanpa Berkas ' . uniqid(), 'img' => 'twibbon/tidak-ada-' . uniqid() . '.png', 'deskripsi' => '', 'slogan' => '-']);
    $this->assertFalse($hilang->dataGenerator()['tersedia']);
    $this->assertNull($hilang->dataGenerator()['bingkai']);

    Livewire::test(DaftarTwibbon::class)
      ->assertViewHas('twibbon', fn ($p) => $p->perPage() === DaftarTwibbon::PER_HALAMAN)
      ->assertSee($hilang->title)->assertSee('Bingkai belum tersedia');
  }
}
