<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\Porprov as HalamanPorprov;
use App\Models\Pengaturan;
use App\Models\Popup;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use App\Models\PorprovMedaliCabor;
use App\Support\Porprov;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman /porprov2026: kartu Kota Kendari, klasemen, jadwal per hari + saringan, venue. Memakai database dev (rollback). */
class PorprovPageTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    PorprovJadwal::query()->delete();
    PorprovKontingen::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    // Bawaan: kab/kota lain tampil, apa pun yang sedang dipilih petugas di database dev.
    Pengaturan::where('slug', 'porprov_tampil_kontingen_lain')->delete();
  }

  protected function tearDown(): void
  {
    Carbon::setTestNow();
    parent::tearDown();
  }

  private function jadwal(string $tanggal, string $waktu, string $cabor, string $atlet, ?string $hasil = null, ?string $medali = null, ?string $venue = 'GOR Kota Kendari'): void
  {
    PorprovJadwal::create(compact('tanggal', 'waktu', 'cabor', 'atlet', 'hasil', 'medali', 'venue') + ['nomor' => 'Final']);
  }

  /** Logo resmi: kanan hero /porprov2026 (desktop) + kartu di awal isi (ponsel), dan di depan judul seksi beranda. */
  public function test_logo_porprov_di_halaman_dan_beranda(): void
  {
    $logo = 'img/porprov/logo-porprov-xv-sultra-2026.webp';
    $this->assertFileExists(public_path($logo));

    $halaman = $this->get('/porprov2026')->assertOk()->getContent();
    $this->assertSame(2, substr_count($halaman, $logo), 'Logo tampil dua kali di halaman Porprov: hero desktop dan kartu ponsel.');

    \App\Models\Pengaturan::updateOrCreate(['slug' => 'porprov_tampil_beranda'], ['label' => 'Porprov: Tampil di Beranda', 'value' => '1']);
    $this->get('/')->assertOk()->assertSee($logo, false)->assertSee('alt="Logo Porprov XV Sultra 2026"', false);
  }

  /** Thumbnail saat tautan /porprov2026 dibagikan (og:image): poster popup yang menautkan ke halaman ini, sebagai JPEG persegi. */
  public function test_thumbnail_tautan_memakai_poster_popup(): void
  {
    Storage::fake('public');
    Storage::disk('public')->put('popup/uji.png', UploadedFile::fake()->image('uji.png', 1080, 1350)->getContent());
    Popup::create(['judul' => 'Poster uji', 'gambar' => 'popup/uji.png', 'tautan' => '/porprov2026', 'aktif' => false]);

    $halaman = $this->get('/porprov2026')->assertOk()->getContent();
    $this->assertMatchesRegularExpression('#<meta property="og:image" content="[^"]+/storage/og/popup/uji\.jpg">#', $halaman);

    $info = getimagesizefromstring(Storage::disk('public')->get('og/popup/uji.jpg'));
    $this->assertSame([1200, 1200, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);
  }

  public function test_fase_acara_dan_hitung_mundur(): void
  {
    $this->assertSame(['fase' => 'pra', 'hariLagi' => 10, 'hariKe' => null, 'jumlahHari' => 7], Porprov::fase(Carbon::parse('2026-11-26 09:00', Porprov::TZ)));
    $this->assertSame(3, Porprov::fase(Carbon::parse('2026-12-08 23:30', Porprov::TZ))['hariKe']);
    $this->assertSame('selesai', Porprov::fase(Carbon::parse('2026-12-13 00:10', Porprov::TZ))['fase']);
  }

  public function test_sebelum_acara_tanpa_data(): void
  {
    Carbon::setTestNow(Carbon::parse('2026-11-26 09:00', Porprov::TZ));

    $this->get('/porprov2026')->assertOk()
      ->assertDontSee('Tuan rumah')
      ->assertDontSee('tuan rumah')
      ->assertSee('10 hari lagi')
      ->assertSee('Venue')
      ->assertSee(count(Porprov::VENUE) . ' cabang olahraga')
      ->assertSee('GOR Apriyani')
      ->assertSee('Jadwal pertandingan belum diumumkan')
      ->assertDontSee('Klasemen kab/kota');
  }

  public function test_klasemen_tampil_setelah_medali_pertama(): void
  {
    PorprovKontingen::where('slug', Porprov::SLUG_KENDARI)->update(['emas' => 3]);

    $this->get('/porprov2026')->assertOk()->assertSee('Klasemen kab/kota')->assertSee('#1');
  }

  /** Khusus Kota Kendari: barisnya membuka jendela medali per cabor (hanya cabor bermedali, emas terbanyak dulu). */
  public function test_baris_kendari_membuka_rincian_per_cabor(): void
  {
    PorprovMedaliCabor::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    PorprovMedaliCabor::where('cabor', 'Tinju')->update(['perunggu' => 4]);
    PorprovMedaliCabor::where('cabor', 'Gulat')->update(['emas' => 4, 'perunggu' => 5]);
    Porprov::sinkronkanKendari();

    $this->assertSame(['Gulat', 'Tinju'], Porprov::caborKendari()->pluck('cabor')->all());

    $halaman = $this->get('/porprov2026')->assertOk()
      ->assertSeeHtml('x-ref="caborKendari"')
      ->assertSee('Medali Kota Kendari per cabor')
      ->assertSeeInOrder(['Gulat', 'Tinju', 'Total Kota Kendari'])
      ->getContent();
    $this->assertSame(1, substr_count($halaman, "\$dispatch('buka-cabor-kendari')"), 'hanya baris Kota Kendari yang bisa diklik');
    $jendela = strstr(strstr($halaman, 'x-ref="caborKendari"'), '</dialog>', true);
    $this->assertStringContainsString('Gulat', $jendela);
    $this->assertStringNotContainsString('Dayung', $jendela, 'cabor tanpa medali tidak tampil');

    // Belum ada medali per cabor: baris Kendari biasa, tanpa jendela.
    PorprovMedaliCabor::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    PorprovKontingen::where('slug', '!=', Porprov::SLUG_KENDARI)->limit(1)->update(['emas' => 1]);
    $this->get('/porprov2026')->assertOk()->assertSee('Klasemen kab/kota')->assertDontSeeHtml('caborKendari');
  }

  /**
   * Centang "Tampilkan kab/kota selain Kota Kendari" dimatikan di /admin-porprov (rekap kab/kota lain terlambat): web
   * hanya menampilkan Kota Kendari, tanpa peringkat dan klasemen; pengganti klasemen = medali Kendari per cabor.
   */
  public function test_kab_kota_lain_bisa_disembunyikan_dari_web(): void
  {
    PorprovMedaliCabor::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    PorprovMedaliCabor::where('cabor', 'Gulat')->update(['emas' => 2, 'perak' => 1]);
    Porprov::sinkronkanKendari();
    PorprovKontingen::where('slug', 'kab-muna')->update(['emas' => 9, 'updated_at' => '2026-12-01 00:00:00']);
    $atur = fn (string $slug, string $nilai) => Pengaturan::updateOrCreate(['slug' => $slug], ['label' => Porprov::PENGATURAN[$slug], 'value' => $nilai]);
    $atur('porprov_tampil_beranda', '1');
    $atur('porprov_tampil_kontingen_lain', '0');

    $data = Porprov::untukWeb();
    $this->assertSame(['Kota Kendari'], $data['klasemen']->pluck('nama')->all());
    $this->assertNull($data['kendari']['peringkat']);
    $this->assertSame('Perolehan Sementara', $data['statusLabel']);
    $this->assertSame(Porprov::formatWaktu(PorprovKontingen::where('slug', Porprov::SLUG_KENDARI)->value('updated_at')), $data['diperbarui']);
    // Panel admin tetap menghitung dari semua kab/kota.
    $this->assertSame(2, Porprov::ringkasan()['kendari']['peringkat']);
    $this->assertSame(16, Porprov::ringkasan()['jumlahKontingen']);

    foreach (['/porprov2026', '/'] as $url) {
      $halaman = $this->get($url)->assertOk()
        ->assertDontSee('Klasemen kab/kota')->assertDontSee('Kab. Muna')->assertDontSee('dari 16 kab/kota')
        ->assertDontSee('Total seluruh kontingen')->assertDontSee('Klasemen Sementara')
        ->assertSee('Perolehan Sementara')
        ->assertSee('Medali Kota Kendari per cabor')->assertSee('Total Kota Kendari')
        ->getContent();
      $this->assertStringNotContainsString('<dialog x-ref="caborKendari"', $halaman, "$url: per cabor tampil sebagai kartu, bukan jendela");
      $this->assertStringContainsString('<dialog x-ref="hasilCabor"', $halaman, "$url: hasil satu cabor dibuka sebagai jendela per cabor");
      $this->assertStringContainsString('>No</th>', $halaman, "$url: daftar cabor bernomor urut");
      $this->assertMatchesRegularExpression('#>3</span>\s*<span[^>]*>total<br>medali</span>#', $halaman, "$url: angka besar kartu Kendari = total medali");
    }

    // Dinyalakan lagi: klasemen dan peringkat kembali.
    $atur('porprov_tampil_kontingen_lain', '1');
    $this->get('/porprov2026')->assertOk()
      ->assertSee('Klasemen kab/kota')->assertSee('Kab. Muna')->assertSee('#2')->assertSee('dari 16 kab/kota')->assertSee('Klasemen Sementara')
      ->assertDontSee('>No</th>', false); // nomor urut cabor hanya di kartu per cabor, tidak di jendela klasemen
    $this->get('/')->assertOk()->assertSee('Klasemen kab/kota')->assertSee('Total seluruh kontingen');
  }

  /** Kartu Kota Kendari: peraih medali terbaru dari Jadwal & hasil (terbaru dulu), di beranda dan /porprov2026. */
  public function test_kartu_kendari_memuat_peraih_medali_terbaru(): void
  {
    PorprovKontingen::where('slug', Porprov::SLUG_KENDARI)->update(['emas' => 1, 'perak' => 1]);
    Pengaturan::updateOrCreate(['slug' => 'porprov_tampil_beranda'], ['label' => Porprov::PENGATURAN['porprov_tampil_beranda'], 'value' => '1']);
    $this->get('/porprov2026')->assertOk()->assertDontSee('Medali terbaru');

    $this->jadwal('2026-12-05', '09:00', 'Karate', 'Atlet Perak Lama', 'Juara 2', 'perak');
    $this->jadwal('2026-12-06', '10:00', 'Tinju', 'Tim Tinju Kota Kendari', 'Juara 1', 'emas');
    $this->jadwal('2026-12-06', '11:00', 'Tinju', 'Atlet Tanpa Medali', 'Kalah angka');

    $this->assertSame(['Tim Tinju', 'Atlet Perak Lama'], Porprov::medaliTerbaru()->pluck('peserta')->all());
    $this->assertSame('6 Des', Porprov::medaliTerbaru()->first()['tanggal']);

    foreach (['/porprov2026', '/'] as $url) {
      $kartu = strstr($this->get($url)->assertOk()->getContent(), 'Medali terbaru');
      $this->assertNotFalse($kartu, "$url: daftar medali terbaru tampil");
      $kartu = strstr($kartu, '</ul>', true);
      $this->assertLessThan(strpos($kartu, 'Atlet Perak Lama'), strpos($kartu, 'Tim Tinju'), "$url: terbaru dulu");
      $this->assertStringNotContainsString('Atlet Tanpa Medali', $kartu);
    }
  }

  /** Venue yang belum diisi di admin diisi venue cabor itu dari daftar venue panitia; cabor tak dikenal: "Menyesuaikan". */
  public function test_venue_kosong_diisi_dari_daftar_venue_panitia(): void
  {
    $this->assertSame('Lapangan Futsal Hotel Plaza Kubra', Porprov::venueCabor('Gulat'));
    $this->assertSame('Aula Dalas Polda Sultra', Porprov::venueCabor('Tinju (Boxing)'));
    $this->assertSame('ASR Sport Center', Porprov::venueCabor('Bola Tangan'), 'lewat nama lain cabor (Handball)');
    $this->assertSame('Pantai Nambo & Gelanggang Renang Brimob', Porprov::venueCabor('Renang'));
    $this->assertSame('Lapangan Tenis Korem', Porprov::venueCabor('Tenis'));
    $this->assertNull(Porprov::venueCabor('Lari Santai'));

    $this->jadwal('2026-12-06', '08:00', 'Gulat', 'Pegulat Tanpa Venue', venue: null);
    $this->jadwal('2026-12-06', '09:00', 'Gulat', 'Pegulat Bervenue', venue: 'GOR Uji');
    $this->jadwal('2026-12-06', '10:00', 'Lari Santai', 'Pelari Tanpa Venue', venue: null);

    Livewire::test(HalamanPorprov::class)->set('hari', 'semua')
      ->assertSeeInOrder(['Pegulat Tanpa Venue', 'Lapangan Futsal Hotel Plaza Kubra', 'Pegulat Bervenue', 'GOR Uji', 'Pelari Tanpa Venue', 'Menyesuaikan'])
      ->assertSeeHtml('query=' . rawurlencode('Lapangan Futsal Hotel Plaza Kubra, Sulawesi Tenggara'))
      ->assertSeeHtml('query=' . rawurlencode('GOR Uji, Kendari'))
      // Venue hasil isian ikut bisa dicari.
      ->set('cari', 'plaza kubra')
      ->assertSee('Pegulat Tanpa Venue')->assertDontSee('Pegulat Bervenue');
  }

  /** Klik cabor di jendela per cabor: hasil pertandingan cabor itu dicari dari Jadwal & hasil menurut nama cabor. */
  public function test_cabor_di_jendela_menampilkan_hasil_pertandingannya(): void
  {
    PorprovMedaliCabor::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    PorprovMedaliCabor::where('cabor', 'Tinju')->update(['emas' => 1, 'perunggu' => 1]);
    PorprovMedaliCabor::where('cabor', 'Golf')->update(['perunggu' => 1]);
    Porprov::sinkronkanKendari();

    // Nama cabor di jadwal diketik bebas; yang belum ada hasilnya dan cabor lain tidak ikut.
    $this->jadwal('2026-12-04', '09:00', 'Tinju (Boxing)', 'Petinju Menang', 'Menang angka');
    $this->jadwal('2026-12-05', '10:00', 'Tinju (Boxing)', 'Petinju Emas', 'Juara 1', 'emas');
    $this->jadwal('2026-12-06', '11:00', 'Tinju (Boxing)', 'Petinju Belum Tanding');
    $this->jadwal('2026-12-05', '08:00', 'Kick Boxing', 'Atlet Kick Boxing', 'Menang');

    $tinju = Porprov::caborKendari()->firstWhere('cabor', 'Tinju')['hasil'];
    $this->assertSame(['Petinju Emas', 'Petinju Menang'], $tinju->pluck('peserta')->all(), 'peraih medali dulu');
    $this->assertSame('Sab, 5 Des', $tinju[0]['tanggal']);
    $this->assertSame('menang', $tinju[1]['kelompok']);
    $this->assertTrue(Porprov::caborKendari()->firstWhere('cabor', 'Golf')['hasil']->isEmpty());

    $halaman = $this->get('/porprov2026')->assertOk()->getContent();
    $jendela = strstr(strstr($halaman, 'x-ref="caborKendari"'), '</dialog>', true);
    $this->assertStringContainsString("lihatRinci('Tinju')", $jendela);
    $this->assertStringContainsString('2 hasil pertandingan', $jendela);
    $this->assertStringContainsString('Petinju Emas', $jendela);
    $this->assertStringContainsString('Menang angka', $jendela);
    $this->assertStringNotContainsString('Petinju Belum Tanding', $jendela);
    $this->assertStringNotContainsString('Atlet Kick Boxing', $jendela);
    $this->assertStringContainsString('Belum ada hasil pertandingan Golf yang tercatat', $jendela);
  }

  public function test_saringan_hari_cari_medali_dan_menunggu_hasil(): void
  {
    Carbon::setTestNow(Carbon::parse('2026-12-07 15:00', Porprov::TZ));
    $this->jadwal('2026-12-06', '08:00', 'Atletik', 'Atlet Satu', 'Juara 1', 'emas', 'Stadion Lakidende');
    $this->jadwal('2026-12-07', '09:00', 'Renang', 'Atlet Dua'); // hari ini, jam sudah lewat, belum ada hasil
    $this->jadwal('2026-12-08', '10:00', 'Tim Bola Voli Kota Kendari', 'Tim Bola Voli Putri Kota Kendari');

    // Selama acara, bawaan = hari ini.
    Livewire::test(HalamanPorprov::class)
      ->assertViewHas('hariAktif', '2026-12-07')
      ->assertSee('Atlet Dua')
      ->assertSee('Menunggu hasil')
      ->assertDontSee('Atlet Satu')
      // Pencarian menjangkau semua hari, termasuk nama venue.
      ->set('cari', 'lakidende')
      ->assertSet('hari', 'semua')
      ->assertSee('Atlet Satu')
      ->assertDontSee('Atlet Dua')
      ->call('hapusSaringan')
      ->set('medali', true)
      ->assertSee('Atlet Satu')
      ->assertDontSee('Atlet Dua')
      ->call('hapusSaringan')
      // Nama tim tanpa "Kota Kendari" yang berulang.
      ->assertSee('Tim Bola Voli Putri')
      ->assertDontSee('Tim Bola Voli Putri Kota Kendari');
  }

  public function test_hari_lain_ditawarkan_saat_hari_terpilih_kosong(): void
  {
    $this->jadwal('2026-12-06', '08:00', 'Karate', 'Atlet Karate');
    $this->jadwal('2026-12-09', '08:00', 'Renang', 'Atlet Renang');

    Livewire::test(HalamanPorprov::class)
      ->set('hari', '2026-12-09')
      ->set('cabor', 'Karate')
      ->assertSee('Ada 1 pertandingan yang cocok di hari lain.')
      ->assertSee('Tampilkan semua hari');
  }

  public function test_jenis_hasil_dan_nama_peserta(): void
  {
    $this->assertSame('menang', HalamanPorprov::jenisHasil('Menang 3-0'));
    $this->assertSame('imbang', HalamanPorprov::jenisHasil('Imbang 1-1'));
    $this->assertNull(HalamanPorprov::jenisHasil('Juara 1 (10,71 detik)'));
    $this->assertSame('Tim Sepak Bola', HalamanPorprov::singkatPeserta('Tim Sepak Bola Kota Kendari'));
    $this->assertSame('Muh. Rizky', HalamanPorprov::singkatPeserta('Muh. Rizky'));
  }
}
