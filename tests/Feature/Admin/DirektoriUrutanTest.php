<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Direktori;
use App\Models\Direktori as ModelDirektori;
use App\Models\Lokasi;
use App\Models\User;
use App\Support\PortalData;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Urutan kategori direktori (seret-lepas di admin) menjadi urutan menu Direktori di portal. */
class DirektoriUrutanTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji direktori', 'email' => uniqid('direktori') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
    ModelDirektori::rapikanUrutan();
  }

  private function assertUrutanRapi(): void
  {
    $this->assertSame(range(1, ModelDirektori::count()), ModelDirektori::terurut()->pluck('urutan')->all());
  }

  /** Nama kategori di dropdown Direktori navbar, sesuai urutan tampil. */
  private function menuNavbar(): array
  {
    return app(PortalData::class)->direktori()->pluck('nama')->all();
  }

  public function test_seret_lepas_mengubah_urutan_menu_direktori_portal(): void
  {
    $awal = ModelDirektori::terurut();
    $ketiga = $awal[2];

    Livewire::test(Direktori::class)
      ->assertSeeHtml('wire:sort="geser"')
      ->call('geser', $ketiga->id, 0)
      ->assertDispatched('toast', pesan: "“{$ketiga->nama}” dipindah ke urutan 1.");

    $this->assertSame(1, $ketiga->fresh()->urutan);
    $this->assertSame(2, $awal[0]->fresh()->urutan);
    $this->assertUrutanRapi();

    // Navbar (dropdown Direktori) dan halaman portal mengikuti urutan baru.
    $this->assertSame(ModelDirektori::terurut()->pluck('nama')->all(), $this->menuNavbar());
    $this->assertSame($ketiga->nama, $this->menuNavbar()[0]);
    $this->get('/aplikasi')->assertOk()->assertSeeInOrder([$ketiga->nama, $awal[0]->nama, $awal[1]->nama]);
  }

  public function test_pil_direktori_menurut_urutan_admin_dengan_kategori_kosong_di_akhir(): void
  {
    $kode = uniqid();
    $kosong = ModelDirektori::create(['nama' => "Kosong $kode", 'slug' => "kosong-$kode", 'urutan' => 0]);
    $berisi = ModelDirektori::create(['nama' => "Berisi $kode", 'slug' => "berisi-$kode", 'urutan' => 0]);
    Lokasi::create(['direktori_id' => $berisi->id, 'nama' => 'Lokasi uji', 'alamat' => 'Jl. Uji', 'latitude' => '-3.97', 'longitude' => '122.51']);
    ModelDirektori::tempatkan($kosong->fresh(), 1);
    ModelDirektori::tempatkan($berisi->fresh(), 2);

    $pil = collect(app(PortalData::class)->menuDirektori())->pluck('title')->all();
    $navbar = $this->menuNavbar();

    // Navbar: persis urutan admin (kosong di urutan 1).
    $this->assertSame(["Kosong $kode", "Berisi $kode"], array_slice($navbar, 0, 2));
    // Pil: Aplikasi Layanan, lalu kategori berisi menurut urutan admin, kategori kosong (diredupkan) di akhir.
    $this->assertSame('Aplikasi Layanan', $pil[0]);
    $this->assertSame("Berisi $kode", $pil[1]);
    $posisiKosong = array_search("Kosong $kode", $pil, true);
    $berisiLain = ModelDirektori::has('lokasi')->count();
    $this->assertGreaterThan($berisiLain, $posisiKosong);
  }

  public function test_tanpa_tambah_dan_hapus_seret_mati_saat_mencari(): void
  {
    // Daftar kategori tetap: tidak ada tombol maupun aksi tambah atau hapus (termasuk centang untuk hapus massal).
    Livewire::test(Direktori::class)
      ->assertDontSee('Tambah direktori')->assertDontSeeHtml('wire:click="tambah"')
      ->assertDontSeeHtml('konfirmasiHapus')->assertDontSeeHtml('kolom-pilih')
      ->assertSee('Kelola lokasi');
    $this->assertFalse(method_exists(Direktori::class, 'tambah'));
    $this->assertFalse(method_exists(Direktori::class, 'simpan'));

    $sebelum = ModelDirektori::terurut()->pluck('id')->all();
    Livewire::test(Direktori::class)->set('cari', 'a')->assertDontSeeHtml('wire:sort="geser"')->call('geser', $sebelum[2], 0);
    Livewire::test(Direktori::class)->call('urutkan', 'nama')->assertDontSeeHtml('wire:sort:handle')->call('geser', $sebelum[2], 0);
    $this->assertSame($sebelum, ModelDirektori::terurut()->pluck('id')->all());

    // Hapus dari admin ditolak walau dipanggil langsung; kategori dan lokasinya tetap ada.
    $pertama = ModelDirektori::terurut()->first();
    Livewire::test(Direktori::class)->call('konfirmasiHapus', $pertama->id)->assertForbidden();
    Livewire::test(Direktori::class)->set('terpilih', [(string) $pertama->id])->call('hapusTerpilih')->assertForbidden();
    $this->assertModelExists($pertama);

    // Di tingkat model (mis. lewat basis data), menghapus tetap merapikan urutan sisanya.
    $baru = ModelDirektori::create(['nama' => 'Kategori Uji Baru', 'slug' => 'kategori-uji-' . uniqid(), 'urutan' => 0]);
    ModelDirektori::tempatkan($baru, 1);
    $this->assertSame('Kategori Uji Baru', app(PortalData::class)->direktori()->first()->nama);
    $baru->delete();
    $this->assertSame($sebelum, ModelDirektori::terurut()->pluck('id')->all());
    $this->assertUrutanRapi();
  }
}
