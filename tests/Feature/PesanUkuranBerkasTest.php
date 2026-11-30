<?php

namespace Tests\Feature;

use App\Support\PesanUkuranBerkas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PesanUkuranBerkasTest extends TestCase
{
  public function test_angka_mb_berformat_indonesia(): void
  {
    $this->assertSame('1', PesanUkuranBerkas::mb(1024));
    $this->assertSame('1,5', PesanUkuranBerkas::mb('1536'));
    $this->assertSame('0,5', PesanUkuranBerkas::mb(512));
    $this->assertSame('300', PesanUkuranBerkas::mb(307200));
  }

  public function test_pesan_ukuran_berkas_memakai_mb(): void
  {
    $pesan = fn (array $data, array $aturan) => Validator::make($data, $aturan, [], ['gambar' => 'gambar'])->errors()->first();

    $this->assertSame('Ukuran gambar tidak boleh lebih dari 1 MB.',
      $pesan(['gambar' => UploadedFile::fake()->image('a.jpg')->size(1100)], ['gambar' => 'image|max:1024']));
    $this->assertSame('Ukuran gambar minimal 0,5 MB.',
      $pesan(['gambar' => UploadedFile::fake()->create('a.pdf', 100)], ['gambar' => 'file|min:512']));
    $this->assertSame('Ukuran gambar harus antara 1 dan 2,5 MB.',
      $pesan(['gambar' => UploadedFile::fake()->create('a.pdf', 100)], ['gambar' => 'file|between:1024,2560']));
  }

  public function test_pesan_teks_dan_angka_tetap_seperti_bawaan(): void
  {
    $this->assertSame('Judul tidak boleh lebih dari 5 karakter.',
      Validator::make(['judul' => 'panjang sekali'], ['judul' => 'string|max:5'])->errors()->first());
    $this->assertSame('Jumlah tidak boleh lebih dari 1024.',
      Validator::make(['jumlah' => 2000], ['jumlah' => 'numeric|max:1024'])->errors()->first());
  }
}
