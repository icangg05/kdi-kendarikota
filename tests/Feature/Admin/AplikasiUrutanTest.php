<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Aplikasi;
use App\Models\Aplikasi as ModelAplikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Aplikasi tampil menurut urutan 1..N (12 teratas di beranda); urutan diatur lewat seret-lepas atau isian urutan. */
class AplikasiUrutanTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji aplikasi', 'email' => uniqid('aplikasi') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
    ModelAplikasi::rapikanUrutan();
  }

  private function buat(string $nama): ModelAplikasi
  {
    $data = ModelAplikasi::create(['nama' => $nama, 'link' => 'https://uji.example.com', 'icon' => '', 'urutan' => ModelAplikasi::count() + 1]);

    return $data->fresh();
  }

  /** Urutan selalu 1..N tanpa celah atau ganda. */
  private function assertUrutanRapi(): void
  {
    $this->assertSame(range(1, ModelAplikasi::count()), ModelAplikasi::terurut()->pluck('urutan')->all());
  }

  public function test_beranda_menampilkan_12_aplikasi_teratas_menurut_urutan(): void
  {
    $kode = uniqid();
    $atas = $this->buat("Teratas $kode");
    $bawah = $this->buat("Terbawah $kode");
    ModelAplikasi::tempatkan($atas, 1);

    $this->assertSame(ModelAplikasi::MAKS_BERANDA, ModelAplikasi::beranda()->count());
    $this->assertSame($atas->id, ModelAplikasi::beranda()->first()->id);
    $this->get('/')->assertOk()->assertSee("Teratas $kode")->assertDontSee("Terbawah $kode");

    // Pindah ke urutan 13: keluar dari beranda.
    ModelAplikasi::tempatkan($atas->fresh(), ModelAplikasi::MAKS_BERANDA + 1);
    $this->assertNotContains($atas->id, ModelAplikasi::beranda()->pluck('id'));
    $this->assertUrutanRapi();

    // Admin: tidak ada lagi sakelar "Di beranda"; 12 teratas berlencana Beranda.
    Livewire::test(Aplikasi::class)
      ->assertDontSee('Di beranda')
      ->assertDontSeeHtml('alihBeranda')
      ->assertSeeHtml('wire:sort="geser"');
  }

  public function test_isian_urutan_dibatasi_dan_aplikasi_lain_menyesuaikan(): void
  {
    $n = ModelAplikasi::count();
    $kedua = ModelAplikasi::terurut()[1];

    Livewire::test(Aplikasi::class)->call('tambah')->assertSet('urutan', $n + 1)->assertSee('1 sampai ' . ($n + 1))
      ->set('nama', 'Aplikasi Sisip')->set('link', 'https://sisip.example.com')
      ->set('urutan', 0)->call('simpan')->assertHasErrors(['urutan' => 'min'])
      ->set('urutan', $n + 2)->call('simpan')->assertHasErrors(['urutan' => 'max'])
      ->set('urutan', 2)->call('simpan')->assertHasNoErrors();

    $baru = ModelAplikasi::where('nama', 'Aplikasi Sisip')->firstOrFail();
    $this->assertSame(2, $baru->urutan);
    $this->assertSame(3, $kedua->fresh()->urutan); // yang tadinya kedua turun satu
    $this->assertUrutanRapi();

    // Ubah: isian berisi posisi sekarang, maksimal N; pindah ke paling bawah.
    Livewire::test(Aplikasi::class)->call('ubah', $baru->id)->assertSet('urutan', 2)
      ->set('urutan', $n + 2)->call('simpan')->assertHasErrors(['urutan' => 'max'])
      ->set('urutan', $n + 1)->call('simpan')->assertHasNoErrors();
    $this->assertSame($n + 1, $baru->fresh()->urutan);
    $this->assertSame(2, $kedua->fresh()->urutan);
    $this->assertUrutanRapi();

    // Hapus: urutan sisanya dirapikan.
    Livewire::test(Aplikasi::class)->call('konfirmasiHapus', ModelAplikasi::terurut()->first()->id)->call('hapus');
    $this->assertSame(1, $kedua->fresh()->urutan);
    $this->assertUrutanRapi();
  }

  public function test_deskripsi_singkat_maksimal_60_karakter_dengan_penghitung(): void
  {
    $this->assertSame(60, ModelAplikasi::MAKS_KETERANGAN);
    $data = $this->buat('Aplikasi Deskripsi');
    $data->update(['keterangan' => 'Layanan uji']);

    Livewire::test(Aplikasi::class)->call('ubah', $data->id)
      ->assertSeeHtml('maxlength="60"')
      // Penghitung dari <x-admin.isian maks>: dihitung Alpine dari nilai Livewire (diuji di peramban).
      ->assertSeeHtml('id="keterangan-hitung"')
      ->assertSeeHtml("hitungKarakter('keterangan', 60)")
      ->assertSeeHtml('aria-describedby="keterangan-hitung"')
      ->set('keterangan', str_repeat('a', 61))->call('simpan')->assertHasErrors(['keterangan' => 'max'])
      ->set('keterangan', str_repeat('é', 60))->call('simpan')->assertHasNoErrors();

    $this->assertSame(str_repeat('é', 60), $data->fresh()->keterangan);
  }

  public function test_seret_lepas_memakai_posisi_di_halaman_yang_tampil(): void
  {
    for ($i = ModelAplikasi::count(); $i < 12; $i++) {
      $this->buat("Isi $i");
    }
    $awal = ModelAplikasi::terurut();

    // Halaman 1: baris ke-5 diseret ke baris pertama (indeks 0).
    Livewire::test(Aplikasi::class)->call('geser', $awal[4]->id, 0)
      ->assertDispatched('toast', pesan: "“{$awal[4]->nama}” dipindah ke urutan 1.");
    $this->assertSame(1, $awal[4]->fresh()->urutan);
    $this->assertSame(2, $awal[0]->fresh()->urutan);
    $this->assertUrutanRapi();

    // Halaman 2 (10 per halaman): indeks 1 di halaman itu = urutan 12.
    $kini = ModelAplikasi::terurut();
    Livewire::test(Aplikasi::class)->set('perHalaman', 10)->call('gotoPage', 2)->call('geser', $kini[0]->id, 1);
    $this->assertSame(12, $kini[0]->fresh()->urutan);
    $this->assertUrutanRapi();

    // Saat mencari atau diurutkan menurut kolom lain: seret dimatikan dan tidak mengubah apa pun.
    $sebelum = ModelAplikasi::terurut()->pluck('id')->all();
    Livewire::test(Aplikasi::class)->set('cari', 'a')->assertDontSeeHtml('wire:sort="geser"')->call('geser', $sebelum[3], 0);
    Livewire::test(Aplikasi::class)->call('urutkan', 'nama')->assertDontSeeHtml('wire:sort:handle')->call('geser', $sebelum[3], 0);
    $this->assertSame($sebelum, ModelAplikasi::terurut()->pluck('id')->all());
  }
}
