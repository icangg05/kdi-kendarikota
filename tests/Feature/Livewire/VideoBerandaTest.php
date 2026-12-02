<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\PpidDokumen;
use App\Livewire\Pages\Video;
use App\Models\Agenda;
use App\Models\DokumenPPID;
use App\Models\Pengumuman;
use App\Models\Youtube;
use App\Support\KanalYoutube;
use App\Support\Waktu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

  public function test_video_baru_dari_kanal_youtube_masuk_tanpa_menimpa_atau_memasukkan_lagi_yang_dihapus(): void
  {
    [$pertama, $kedua, $manual, $dihapus, $pendek] = collect(range(1, 5))->map(fn () => Str::random(11))->all();
    Http::fake(['www.youtube.com/feeds/*' => Http::response(self::feed([
      // Urutan feed: terbaru dulu. 23.30 UTC = 07.30 WITA keesokan harinya.
      [$kedua, 'Video kedua', '2026-11-30T02:00:00+00:00', "Baris satu\nBaris & dua"],
      [$pertama, 'Video pertama', '2026-11-29T23:30:00+00:00', ''],
      [$manual, 'Judul dari kanal', '2026-11-28T01:00:00+00:00', 'Deskripsi kanal'],
      [$dihapus, 'Dihapus admin', '2026-11-27T01:00:00+00:00', 'Isi'],
      [$pendek, 'Video Shorts', '2026-11-26T01:00:00+00:00', 'Isi', true],
    ]))]);
    Youtube::create(['link' => $manual, 'judul' => 'Judul admin', 'tanggal' => '2026-01-01', 'deskripsi' => 'Isi admin']);
    Youtube::create(['link' => $dihapus, 'judul' => 'Tidak relevan', 'tanggal' => '2026-01-01', 'deskripsi' => 'Isi'])->delete();

    $this->assertSame(['baru' => 2, 'dikembalikan' => 0], KanalYoutube::sinkron());
    Http::assertSent(fn ($r) => str_contains($r->url(), 'channel_id=UCKMR32qAPIHaaPoZ_vcWQtw'));

    // Judul, tanggal WITA, dan deskripsi dari feed; deskripsi kosong jadi null.
    $v1 = Youtube::where('link', $pertama)->sole();
    $v2 = Youtube::where('link', $kedua)->sole();
    $this->assertSame(['Video pertama', '2026-11-30', null], [$v1->judul, $v1->tanggal->toDateString(), $v1->deskripsi]);
    $this->assertSame(['Video kedua', '2026-11-30', "Baris satu\nBaris & dua"], [$v2->judul, $v2->tanggal->toDateString(), $v2->deskripsi]);
    // Tanggal sama: yang terbit belakangan tetap tampil lebih dulu.
    $this->assertSame([$kedua, $pertama], Youtube::query()->terbaru()->whereIn('link', [$pertama, $kedua])->pluck('link')->all());

    // Video yang sudah ada tidak digandakan/ditimpa; yang dihapus admin dan Shorts tidak masuk.
    $this->assertSame(['Judul admin'], Youtube::where('link', $manual)->pluck('judul')->all());
    $this->assertFalse(Youtube::where('link', $dihapus)->exists());
    $this->assertSame(1, Youtube::withTrashed()->where('link', $dihapus)->count());
    $this->assertFalse(Youtube::withTrashed()->where('link', $pendek)->exists());

    $this->assertSame(['baru' => 0, 'dikembalikan' => 0], KanalYoutube::sinkron());

    // Penarikan manual (tombol admin): hanya video yang pernah dihapus yang ditambah, dari baris lamanya (tanpa ganda);
    // isian kosongnya dilengkapi dari feed, suntingan admin tetap.
    Youtube::where('link', $dihapus)->withTrashed()->update(['deskripsi' => null]);
    $this->assertSame(['baru' => 0, 'dikembalikan' => 1], KanalYoutube::sinkron(kembalikanTerhapus: true));
    $kembali = Youtube::where('link', $dihapus)->sole();
    $this->assertSame(['Tidak relevan', 'Isi'], [$kembali->judul, $kembali->deskripsi]);
    $this->assertSame(1, Youtube::withTrashed()->where('link', $dihapus)->count());
    $this->assertSame(['baru' => 0, 'dikembalikan' => 0], KanalYoutube::sinkron(kembalikanTerhapus: true));
    foreach ([$pertama, $kedua, $manual, $dihapus] as $link) {
      $this->assertSame(1, Youtube::withTrashed()->where('link', $link)->count(), "$link ganda");
    }
  }

  public function test_setiap_penarikan_hanya_sepuluh_video_terbaru_kanal(): void
  {
    $id = collect(range(1, 12))->map(fn () => Str::random(11));
    // Feed sengaja tidak urut: yang diambil tetap 10 dengan waktu terbit terbaru.
    Http::fake(['www.youtube.com/feeds/*' => Http::response(self::feed($id->map(fn ($v, $i) => [
      $v, "Video $i", now()->subDays(12 - $i)->toIso8601String(), 'Isi',
    ])->shuffle()->all()))]);

    $this->assertSame(['baru' => KanalYoutube::JUMLAH, 'dikembalikan' => 0], KanalYoutube::sinkron());
    $this->assertSame(10, KanalYoutube::JUMLAH);
    $this->assertSame($id->slice(2)->sort()->values()->all(), Youtube::whereIn('link', $id)->pluck('link')->sort()->values()->all());
  }

  public function test_sinkron_kanal_paling_sering_sekali_per_jam_dan_gagalnya_tidak_mengganggu(): void
  {
    config(['services.youtube.sinkron' => true]);
    $this->withoutDefer();
    Http::fake(['www.youtube.com/feeds/*' => Http::response('galat', 500)]);

    KanalYoutube::sinkronBilaPerlu();
    KanalYoutube::sinkronBilaPerlu();
    Http::assertSentCount(1);

    $this->travel(KanalYoutube::JEDA_MENIT + 1)->minutes();
    KanalYoutube::sinkronBilaPerlu();
    Http::assertSentCount(2);

    // Dimatikan (YOUTUBE_SINKRON=false): tidak menghubungi YouTube sama sekali.
    config(['services.youtube.sinkron' => false]);
    $this->travel(KanalYoutube::JEDA_MENIT + 1)->minutes();
    KanalYoutube::sinkronBilaPerlu();
    Http::assertSentCount(2);
  }

  /** Feed Atom kanal seperti aslinya; entri: [id, judul, terbit, deskripsi, shorts?]. */
  private static function feed(array $entri): string
  {
    $isi = collect($entri)->map(fn (array $e) => '<entry><id>yt:video:' . $e[0] . '</id><yt:videoId>' . $e[0] . '</yt:videoId>'
      . '<yt:channelId>UCKMR32qAPIHaaPoZ_vcWQtw</yt:channelId><title>' . e($e[1]) . '</title>'
      . '<link rel="alternate" href="https://www.youtube.com/' . (($e[4] ?? false) ? 'shorts/' : 'watch?v=') . $e[0] . '"/>'
      . '<published>' . $e[2] . '</published><updated>' . $e[2] . '</updated>'
      . '<media:group><media:title>' . e($e[1]) . '</media:title><media:description>' . e($e[3]) . '</media:description></media:group></entry>')->implode('');

    return '<?xml version="1.0" encoding="UTF-8"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/"'
      . ' xmlns="http://www.w3.org/2005/Atom"><title>Kendari Kota</title>' . $isi . '</feed>';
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
