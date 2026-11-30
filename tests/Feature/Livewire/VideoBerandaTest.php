<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\PpidDokumen;
use App\Livewire\Pages\Video;
use App\Models\Agenda;
use App\Models\DokumenPPID;
use App\Models\Pengumuman;
use App\Models\Youtube;
use App\Support\Waktu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Video kegiatan (judul, beranda = video terbaru, halaman semua video), tanggal relatif beranda, hitungan unduhan di detail. */
class VideoBerandaTest extends TestCase
{
  use DatabaseTransactions;

  public function test_video_menyimpan_id_dari_tautan_dan_mengisi_judul_kosong_dari_youtube(): void
  {
    Http::fake([
      'www.youtube.com/oembed*' => Http::response(['title' => 'Peresmian Taman Kota']),
      // Halaman tonton: tanggal unggah (zona Pasifik, jadi tanggal WITA-nya sehari setelahnya) dan deskripsi.
      'www.youtube.com/watch*' => Http::response('<meta itemprop="datePublished" content="2024-02-13T19:18:33-08:00">'
        . '<script>var x = {"videoDetails":{"shortDescription":"Peresmian taman oleh Wali Kota.\\nBaris kedua \\"kutip\\"."}};</script>'),
    ]);

    $v = Youtube::create(['link' => 'https://www.youtube.com/watch?v=AbCdEfGhIjK&t=10s']);
    $this->assertSame('AbCdEfGhIjK', $v->link);
    $this->assertSame('Peresmian Taman Kota', $v->judul);
    $this->assertSame('2024-02-14', $v->tanggal->toDateString());
    $this->assertSame("Peresmian taman oleh Wali Kota.\nBaris kedua \"kutip\".", $v->deskripsi);

    // Simpan ulang tanpa mengganti tautan (mis. hanya judul) tidak memanggil YouTube lagi.
    $permintaan = count(Http::recorded());
    $v->update(['judul' => 'Peresmian Taman Kota (ubah)']);
    $this->assertSame('Peresmian Taman Kota (ubah)', $v->fresh()->judul);
    $this->assertCount($permintaan, Http::recorded());
    $this->assertSame('ZyXwVuTsRqP', Youtube::idDari('https://youtu.be/ZyXwVuTsRqP'));

    // Judul yang diisi admin tidak ditimpa.
    $w = Youtube::create(['link' => 'QwErTyUiOpA', 'judul' => 'Judul admin']);
    $this->assertSame('Judul admin', $w->judul);
  }

  public function test_beranda_menampilkan_video_terbaru_lalu_halaman_semua_video(): void
  {
    Http::fake(['www.youtube.com/*' => Http::response('')]);
    $kode = 'Uji' . uniqid();
    // Centang lama (tampil_beranda) tidak berpengaruh lagi: yang tampil 5 video dengan tanggal unggah terbaru.
    $lama = Youtube::create(['link' => 'AAAAAAAAAA1', 'judul' => "$kode lama dicentang", 'tanggal' => '2001-01-01', 'tampil_beranda' => true]);
    $baru = collect(range(1, Youtube::MAKS_BERANDA))->map(fn ($i) => Youtube::create([
      'link' => 'BBBBBBBBBB' . $i, 'judul' => "$kode baru $i", 'tanggal' => now()->addDays($i)->toDateString(),
    ]));

    $beranda = Youtube::beranda();
    $this->assertSame($baru->reverse()->pluck('id')->values()->all(), $beranda->pluck('id')->all());
    $this->assertFalse($beranda->contains($lama));
    $this->get('/')->assertOk()->assertSee("$kode baru 5")->assertDontSee("$kode lama dicentang")->assertSee('Semua video')
      ->assertSeeInOrder(["$kode baru 5", "$kode baru 4", "$kode baru 3"]);

    // Halaman Video: semua video, terbaru dulu.
    $this->get('/event/video')->assertOk()->assertSeeInOrder(["$kode baru 5", "$kode baru 1"]);
    Livewire::test(Video::class)->set('cari', "$kode lama")->assertSee("$kode lama dicentang")->assertDontSee("$kode baru 1");
  }

  public function test_tanggal_relatif_beranda(): void
  {
    $this->assertSame('Hari ini', Waktu::relatif(now(Waktu::TZ)));
    $this->assertSame('Besok', Waktu::relatif(now(Waktu::TZ)->addDay()));
    $this->assertSame('3 hari lagi', Waktu::relatif(now(Waktu::TZ)->addDays(3)));
    $this->assertSame('1 tahun yang lalu', Waktu::relatif(now(Waktu::TZ)->subMonths(14)));

    // Warta: pengumuman terbaru tampil walau lama, dengan tanggal relatif.
    $kode = 'UJI' . uniqid();
    Pengumuman::create(['judul' => "Pengumuman $kode", 'link' => 'https://contoh.test/x.pdf', 'sumber' => 'Diskominfo', 'tanggal' => now()->addMinute()]);
    Agenda::create(['nama' => "Rapat $kode", 'deskripsi' => 'Uji', 'tanggal' => now(Waktu::TZ)->addDays(3)->toDateString(), 'lokasi' => 'Aula']);
    $this->get('/')->assertSee("Pengumuman $kode")->assertSee("Rapat $kode")->assertSee('3 hari lagi');
  }

  public function test_detail_menaikkan_hitungan_unduhan_saat_diklik(): void
  {
    Storage::fake('public');
    Storage::disk('public')->put('dokumen-ppid/uji.pdf', '%PDF-1.4 uji');
    $dok = DokumenPPID::create([
      'kategori' => 'informasi-berkala', 'judul' => 'Unduh Uji ' . uniqid(), 'slug' => 'unduh-uji-' . uniqid(),
      'tanggal_publish' => now(), 'lampiran' => 'dokumen-ppid/uji.pdf', 'total_unduh' => 41,
    ]);

    Livewire::test(PpidDokumen::class, ['jenisInformasi' => 'informasi-berkala', 'slug' => $dok->slug])
      ->assertSeeHtml('diunduh: 41')->assertSeeHtml('x-on:click="diunduh++"')->assertSee('41');

    $this->get(route('downloadDokumenPPID', $dok->kodeSamaran()))->assertOk()->assertDownload();
    $this->assertSame(42, (int) $dok->fresh()->total_unduh);
  }
}
