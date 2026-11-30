<?php

namespace Tests\Feature;

use App\Livewire\Admin\Portal\Aplikasi as AdminAplikasi;
use App\Models\Aplikasi;
use App\Models\User;
use App\Support\Gambar;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Thumbnail WebP (Gambar::kecil): bila tidak bisa dibuat/disimpan, gambar asli dipakai. Logo aplikasi di portal: thumbnail, diperbesar ke gambar asli. */
class GambarThumbnailTest extends TestCase
{
  use DatabaseTransactions;

  private function ikonAsli(string $path): void
  {
    Storage::disk('public')->put($path, UploadedFile::fake()->image('ikon.png', 600, 600)->getContent());
  }

  public function test_thumbnail_dibuat_dari_gambar_asli(): void
  {
    Storage::fake('public');
    $this->ikonAsli('icon-aplikasi/uji.png');

    $this->assertSame(asset('storage/thumb/128/icon-aplikasi/uji.webp'), Gambar::kecil('icon-aplikasi/uji.png', 128, 'aplikasi'));
    Storage::disk('public')->assertExists('thumb/128/icon-aplikasi/uji.webp');
  }

  public function test_thumbnail_gagal_disimpan_memakai_gambar_asli(): void
  {
    Storage::fake('public');
    $this->ikonAsli('icon-aplikasi/uji.png');
    // Folder thumbnail ada tapi tidak bisa ditulisi (mis. izin folder di server): put() tidak melempar galat, hanya
    // mengembalikan false karena disk public memakai throw=false.
    $folder = Storage::disk('public')->path('thumb/128/icon-aplikasi');
    Storage::disk('public')->makeDirectory('thumb/128/icon-aplikasi');
    chmod($folder, 0555);

    try {
      $this->assertSame(asset('storage/icon-aplikasi/uji.png'), Gambar::kecil('icon-aplikasi/uji.png', 128, 'aplikasi'));
      Storage::disk('public')->assertMissing('thumb/128/icon-aplikasi/uji.webp');
    } finally {
      chmod($folder, 0755);
    }
  }

  public function test_logo_aplikasi_di_portal_thumbnail_dan_diperbesar_ke_gambar_asli(): void
  {
    Storage::fake('public');
    $this->ikonAsli('icon-aplikasi/uji.png');
    $asli = asset('storage/icon-aplikasi/uji.png');

    // Portal: thumbnail; logo = tautan perbesar (Fancybox) ke gambar asli; thumbnail gagal dimuat → asli → bawaan.
    $this->blade('<x-public.ikon-aplikasi :aplikasi="$a" />', ['a' => new Aplikasi(['nama' => 'Aplikasi Uji', 'icon' => 'icon-aplikasi/uji.png'])])
      ->assertSee('src="' . asset('storage/thumb/128/icon-aplikasi/uji.webp') . '"', false)
      ->assertSee('href="' . $asli . '" data-fancybox="aplikasi" data-type="image" data-caption="Aplikasi Uji" aria-label="Perbesar logo Aplikasi Uji"', false)
      ->assertSee('data-cadangan="' . e(json_encode([$asli, Gambar::bawaan('aplikasi')], JSON_UNESCAPED_SLASHES)) . '"', false);

    // Berkas asli tidak ada: ikon bawaan, tidak bisa diperbesar.
    $this->blade('<x-public.ikon-aplikasi :aplikasi="$a" />', ['a' => new Aplikasi(['nama' => 'Aplikasi Hilang', 'icon' => 'icon-aplikasi/hilang.png'])])
      ->assertSee('src="' . Gambar::bawaan('aplikasi') . '"', false)
      ->assertDontSee('data-fancybox', false)
      ->assertDontSee('data-cadangan', false);

    // Admin: tabel memakai thumbnail 96px, form ubah menampilkan gambar asli.
    $this->actingAs(User::create(['name' => 'Uji ikon', 'email' => uniqid('ikon') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
    $app = Aplikasi::create(['nama' => 'Aplikasi Uji Ikon', 'icon' => 'icon-aplikasi/uji.png', 'link' => 'https://uji.test', 'urutan' => 1]);
    Livewire::test(AdminAplikasi::class)->set('cari', 'Aplikasi Uji Ikon')
      ->assertSeeHtml('src="' . asset('storage/thumb/96/icon-aplikasi/uji.webp') . '"')
      ->call('ubah', $app->id)
      ->assertSeeHtml('src="' . Storage::disk('public')->url('icon-aplikasi/uji.png') . '" alt="Pratinjau gambar"');
  }
}
