<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Popup;
use App\Models\Popup as ModelPopup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Popup beranda: kelola di /admin/popup (gambar, tautan, aktif; hanya satu aktif) dan tampil di beranda. */
class PopupBerandaTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    // Database dev sudah berisi popup contoh Porprov yang aktif.
    ModelPopup::query()->update(['aktif' => false]);
  }

  private function masukAdmin(): void
  {
    $this->actingAs(User::create(['name' => 'Uji popup', 'email' => uniqid('popup') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_admin_menambah_popup_lalu_tampil_di_beranda_dan_hanya_satu_yang_aktif(): void
  {
    Storage::fake('public');
    $this->masukAdmin();

    Livewire::test(Popup::class)
      ->call('tambah')
      ->set('judul', 'Popup uji pertama')
      ->set('tautan', '/porprov2026')
      ->set('gambarBaru', UploadedFile::fake()->image('poster.jpg', 1080, 1350))
      ->call('simpan')
      ->assertHasNoErrors()
      ->assertSet('formTerbuka', false)
      ->assertDispatched('toast');

    $pertama = ModelPopup::where('judul', 'Popup uji pertama')->firstOrFail();
    $this->assertTrue($pertama->aktif);
    $this->assertStringStartsWith('popup/', $pertama->gambar);
    Storage::disk('public')->assertExists($pertama->gambar);

    $this->get('/')->assertOk()->assertSee('Popup uji pertama')->assertSee('popup-beranda-judul')->assertSee('href="/porprov2026"', false);

    // Popup kedua yang diaktifkan mematikan yang pertama.
    Livewire::test(Popup::class)
      ->call('tambah')
      ->set('judul', 'Popup uji kedua')
      ->set('tautan', 'https://contoh.test/info')
      ->set('gambarBaru', UploadedFile::fake()->image('lanskap.png', 1600, 900))
      ->call('simpan')
      ->assertHasNoErrors();

    $this->assertFalse($pertama->fresh()->aktif);
    $this->assertSame(1, ModelPopup::where('aktif', true)->count());
    $this->get('/')->assertSee('Popup uji kedua')->assertDontSee('Popup uji pertama')->assertSee('target="_blank"', false);

    // Sakelar di daftar: nonaktifkan, beranda tanpa popup.
    $kedua = ModelPopup::where('judul', 'Popup uji kedua')->firstOrFail();
    Livewire::test(Popup::class)->call('alihAktif', $kedua->id)->assertDispatched('toast');
    $this->assertFalse($kedua->fresh()->aktif);
    $this->get('/')->assertOk()->assertDontSee('popup-beranda-judul');

    // Mengaktifkan satu popup mematikan yang lain, dan sakelar di daftar ikut data server (tombol aria-checked, bukan
    // checkbox yang menyimpan status centangnya sendiri di browser).
    $komponen = Livewire::test(Popup::class)->call('alihAktif', $pertama->id)->call('alihAktif', $kedua->id);
    $this->assertFalse($pertama->fresh()->aktif);
    $komponen->assertSeeHtml('aria-checked="true" aria-label="Aktif di beranda: Popup uji kedua"')
      ->assertSeeHtml('aria-checked="false" aria-label="Aktif di beranda: Popup uji pertama"');
    $kedua->update(['aktif' => false]);

    // Ganti gambar menghapus berkas lama; hapus popup menghapus berkasnya.
    $lama = $kedua->gambar;
    Livewire::test(Popup::class)
      ->call('ubah', $kedua->id)
      ->assertSet('judul', 'Popup uji kedua')
      ->set('gambarBaru', UploadedFile::fake()->image('baru.jpg', 1080, 1350))
      ->call('simpan')
      ->assertHasNoErrors();
    Storage::disk('public')->assertMissing($lama);

    $baru = $kedua->fresh()->gambar;
    Livewire::test(Popup::class)->call('konfirmasiHapus', $kedua->id)->call('hapus');
    $this->assertNull(ModelPopup::find($kedua->id));
    Storage::disk('public')->assertMissing($baru);
  }

  public function test_tautan_harus_alamat_situs_atau_http_dan_gambar_wajib(): void
  {
    Storage::fake('public');
    $this->masukAdmin();

    Livewire::test(Popup::class)
      ->call('tambah')
      ->set('judul', 'Popup tautan salah')
      ->set('tautan', 'javascript:alert(1)')
      ->call('simpan')
      ->assertHasErrors(['tautan', 'gambarBaru']);

    foreach (['//situs-lain.test', 'ftp://contoh.test/berkas'] as $tautan) {
      Livewire::test(Popup::class)->call('tambah')->set('tautan', $tautan)->call('simpan')->assertHasErrors(['tautan']);
    }

    // Tanpa tautan boleh.
    Livewire::test(Popup::class)
      ->call('tambah')
      ->set('judul', 'Popup tanpa tautan')
      ->set('gambarBaru', UploadedFile::fake()->image('poster.jpg', 800, 1000))
      ->call('simpan')
      ->assertHasNoErrors();
    $this->assertNull(ModelPopup::where('judul', 'Popup tanpa tautan')->value('tautan'));
  }

  public function test_popup_tidak_tampil_bila_berkas_gambarnya_hilang(): void
  {
    Storage::fake('public');
    ModelPopup::create(['judul' => 'Popup berkas hilang', 'gambar' => 'popup/tidak-ada.webp', 'aktif' => true]);

    $this->assertNull(ModelPopup::beranda());
    $this->get('/')->assertOk()->assertDontSee('Popup berkas hilang');
  }

  public function test_halaman_popup_hanya_untuk_admin_portal(): void
  {
    $this->actingAs(User::create(['name' => 'Uji PPID', 'email' => uniqid('ppid') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ppid']));
    $this->get(route('admin.popup'))->assertRedirect('/admin-ppid');

    $this->masukAdmin();
    $this->get(route('admin.popup'))->assertOk()->assertSee('Popup beranda');
  }
}
