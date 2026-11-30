<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Twibbon;
use App\Models\Twibbon as ModelTwibbon;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Twibbon di admin: dua versi bingkai (terkompres untuk tampilan, asli _HD_ untuk generator) dan kuota beranda. */
class TwibbonAdminTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('public');
    $this->actingAs(User::create(['name' => 'Uji twibbon', 'email' => uniqid('twibbon') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  /** PNG transparan berisi derau acak: cukup "berat" sehingga versi WebP-nya lebih kecil (jalur kompres benar-benar dipakai). */
  private function bingkaiPng(string $nama): UploadedFile
  {
    $g = imagecreatetruecolor(400, 400);
    imagesavealpha($g, true);
    imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
    mt_srand(7);
    for ($y = 0; $y < 400; $y++) {
      for ($x = 0; $x < 400; $x++) {
        if ($x < 60 || $x > 340 || $y < 60 || $y > 340) {
          imagesetpixel($g, $x, $y, imagecolorallocatealpha($g, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), 0));
        }
      }
    }
    ob_start();
    imagepng($g);

    return UploadedFile::fake()->createWithContent($nama, ob_get_clean());
  }

  private function buat(string $judul, bool $beranda = false): ModelTwibbon
  {
    return ModelTwibbon::create(['title' => $judul, 'slogan' => '-', 'deskripsi' => 'Uji', 'img' => 'twibbon/uji/' . uniqid() . '.png', 'tampil_beranda' => $beranda]);
  }

  public function test_unggah_menyimpan_versi_kompres_dan_versi_hd(): void
  {
    $berkas = $this->bingkaiPng('Hari Guru 2026.png');

    Livewire::test(Twibbon::class)
      ->call('tambah')
      ->set('title', 'Hari Guru 2026')
      ->set('slogan', 'Guru Hebat')
      ->set('deskripsi', 'Pakai #harigurukendari')
      ->set('gambarBaru', $berkas)
      ->call('simpan')
      ->assertHasNoErrors();

    $data = ModelTwibbon::where('title', 'Hari Guru 2026')->firstOrFail();
    $disk = Storage::disk('public');

    // Tampilan: WebP terkompres, nama asli + timestamp.
    $this->assertMatchesRegularExpression('#^twibbon/\d{4}/Hari Guru 2026_\d{10}\.webp$#', $data->img);
    // Generator: berkas asli apa adanya, nama ditandai HD.
    $this->assertMatchesRegularExpression('#^twibbon/\d{4}/Hari Guru 2026_HD_\d{10}\.png$#', $data->img_hd);
    $this->assertSame(file_get_contents($berkas->getRealPath()), $disk->get($data->img_hd));
    $this->assertLessThan($disk->size($data->img_hd), $disk->size($data->img));

    $generator = $data->dataGenerator();
    $this->assertTrue($generator['tersedia']);
    $this->assertSame('/storage/' . str_replace(' ', '%20', $data->img_hd), $generator['bingkai']);

    // Kolom aksi: "Lihat HD" membuka berkas asli yang sama dengan generator, di tab baru.
    Livewire::test(Twibbon::class)->assertSeeHtml('<a href="' . $generator['bingkai'] . '" target="_blank" rel="noopener"')->assertSee('Lihat HD');

    // Ganti bingkai: kedua berkas lama dihapus; hapus data: kedua berkas baru ikut terhapus.
    [$lamaKecil, $lamaHd] = [$data->img, $data->img_hd];
    $this->travel(2)->seconds();
    Livewire::test(Twibbon::class)->call('ubah', $data->id)->set('gambarBaru', $this->bingkaiPng('Hari Guru 2026.png'))->call('simpan')->assertHasNoErrors();
    $data->refresh();
    $disk->assertMissing($lamaKecil);
    $disk->assertMissing($lamaHd);
    $disk->assertExists([$data->img, $data->img_hd]);

    Livewire::test(Twibbon::class)->call('konfirmasiHapus', $data->id)->call('hapus');
    $disk->assertMissing([$data->img, $data->img_hd]);
  }

  public function test_data_lama_tanpa_versi_hd_memakai_berkas_img(): void
  {
    Storage::disk('public')->put('twibbon/2024/Lama.png', 'png');
    $lama = ModelTwibbon::create(['title' => 'Lama', 'slogan' => '-', 'deskripsi' => '', 'img' => 'twibbon/2024/Lama.png']);

    $this->assertSame('/storage/twibbon/2024/Lama.png', $lama->dataGenerator()['bingkai']);
    $this->assertSame('/storage/twibbon/2024/Lama.png', $lama->urlBingkaiHd());

    // Berkas tidak ada di server: tidak ada tautan HD.
    $hilang = ModelTwibbon::create(['title' => 'Hilang', 'slogan' => '-', 'deskripsi' => '', 'img' => 'twibbon/2024/tidak-ada.png']);
    $this->assertNull($hilang->urlBingkaiHd());
  }

  public function test_beranda_maksimal_empat_dan_kosong_bila_tidak_ada_yang_dicentang(): void
  {
    ModelTwibbon::query()->update(['tampil_beranda' => false]);
    $this->buat('Twibbon Tidak Dicentang');

    // Tidak ada yang dicentang: seksi twibbon tidak tampil (bukan diganti twibbon terbaru).
    $this->assertCount(0, ModelTwibbon::beranda());
    $this->get('/')->assertOk()->assertDontSee('judul-twibbon');

    $dicentang = collect(range(1, 4))->map(fn ($i) => $this->buat("Twibbon Beranda $i", true));
    $kelima = $this->buat('Twibbon Kelima');

    Livewire::test(Twibbon::class)
      ->assertSee('4 dari 4 slot beranda terpakai')
      ->call('alihBeranda', $kelima->id)
      ->assertDispatched('toast', pesan: 'Sudah 4 twibbon tampil di beranda. Matikan salah satu dulu.', jenis: 'galat');
    $this->assertFalse($kelima->fresh()->tampil_beranda);

    // Form: centang beranda saat kuota penuh ditolak; tambah baru bawaannya tidak dicentang.
    Livewire::test(Twibbon::class)->call('tambah')->assertSet('tampil_beranda', false);
    Livewire::test(Twibbon::class)->call('ubah', $kelima->id)->set('tampil_beranda', true)->call('simpan')->assertHasErrors(['tampil_beranda']);

    $this->assertEqualsCanonicalizing($dicentang->pluck('id')->all(), ModelTwibbon::beranda()->pluck('id')->all());
    $this->get('/')->assertSee('judul-twibbon')->assertSee('Twibbon Beranda 4')->assertDontSee('Twibbon Kelima');

    // Matikan satu: slot kembali tersedia.
    Livewire::test(Twibbon::class)->call('alihBeranda', $dicentang->first()->id)->call('alihBeranda', $kelima->id);
    $this->assertTrue($kelima->fresh()->tampil_beranda);
  }
}
