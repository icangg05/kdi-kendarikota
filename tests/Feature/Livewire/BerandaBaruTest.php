<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Admin\Portal\Demografi as AdminDemografi;
use App\Livewire\Admin\Portal\DemografiKelurahan;
use App\Livewire\Admin\Portal\Pesan;
use App\Livewire\FormKontak;
use App\Livewire\Pages\Demografi;
use App\Models\Agenda;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\PesanKontak;
use App\Models\User;
use App\Support\Captcha;
use App\Support\Demografi as DataDemografi;
use App\Support\StatistikPengunjung;
use App\Support\Waktu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tambahan beranda 28 Nov 2026: seksi agenda, statistik pengunjung, peta demografi + halaman /profil/demografi + admin,
 * dan form kontak + kotak masuk admin.
 */
class BerandaBaruTest extends TestCase
{
  use DatabaseTransactions;

  private function masukAdmin(): void
  {
    $this->actingAs(User::create(['name' => 'Uji beranda', 'email' => uniqid('beranda') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_seksi_agenda_menyorot_agenda_terdekat_dan_tab_warta_hanya_pengumuman(): void
  {
    $kode = 'UJI' . uniqid();
    Agenda::create(['nama' => "Sorotan $kode", 'deskripsi' => 'Uji', 'tanggal' => now(Waktu::TZ)->addDays(6)->toDateString(), 'lokasi' => 'Taman Kota']);
    Agenda::create(['nama' => "Berikutnya $kode", 'deskripsi' => 'Uji', 'tanggal' => now(Waktu::TZ)->addDays(9)->toDateString(), 'lokasi' => 'Aula']);

    $this->get('/')->assertOk()
      ->assertSeeInOrder(['Agenda terdekat', "Sorotan $kode", 'Dimulai dalam', '6', 'hari', 'Simpan ke kalender', 'Agenda lainnya', "Berikutnya $kode", 'Mendatang'])
      ->assertDontSee('Pengumuman & agenda');
  }

  public function test_kartu_video_tanpa_deskripsi_dan_deskripsi_di_modal(): void
  {
    \Illuminate\Support\Facades\Http::fake(['www.youtube.com/*' => \Illuminate\Support\Facades\Http::response('')]);
    // Tanggal unggah terbaru supaya masuk video beranda (beranda = video terbaru).
    \App\Models\Youtube::create(['link' => 'DeskripsiUj1', 'judul' => 'Video uji deskripsi', 'tanggal' => '2099-02-23',
      'deskripsi' => 'Kalimat deskripsi uji yang hanya boleh muncul di modal.']);

    foreach (['/', '/event/video'] as $alamat) {
      $this->get($alamat)->assertOk()
        // Deskripsi hanya dikirim ke modal lewat data Alpine kartu, tidak dicetak sebagai teks kartu.
        ->assertDontSee('>Kalimat deskripsi uji yang hanya boleh muncul di modal.<', false)
        ->assertSee('deskripsi = ', false)->assertSee('Selengkapnya')->assertSee('Diunggah 23 Februari 2099');
    }
  }

  public function test_form_kontak_menandai_isian_wajib_dengan_bintang_merah(): void
  {
    $bintang = 'text-rose-600" aria-hidden="true">*</span>';
    $html = Livewire::test(FormKontak::class)->html();

    $this->assertStringContainsString('Isian bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.', $html);
    // Lima isian wajib (nama, email, subjek, pesan, kode) berbintang; telepon opsional tidak.
    $this->assertSame(5, substr_count($html, $bintang));
    $telepon = substr($html, strpos($html, 'Nomor telepon/WhatsApp'), 200);
    $this->assertStringContainsString('(opsional)', $telepon);
    $this->assertStringNotContainsString($bintang, $telepon);
  }

  public function test_form_kontak_subjek_dipilih_atau_ditulis_sendiri(): void
  {
    RateLimiter::clear('kontak:ip:127.0.0.1');
    $kode = fn () => Captcha::kode(FormKontak::class);
    $isi = fn ($t) => $t->set('nama', 'Warga Subjek')->set('email', 'subjek@uji.test')->set('pesan', 'Pesan uji pilihan subjek form kontak.');

    // Pilihan bersaringan dengan placeholder; tanpa "Lainnya" tidak ada isian tulis sendiri.
    $komponen = Livewire::test(FormKontak::class)
      ->assertSeeHtml('x-data="pilihCari({ id: \'subjek\'')
      ->assertSee('Pilih subjek…')->assertSee('Kendala atau kesalahan di portal ini')->assertSee('Lainnya (tulis sendiri)')
      ->assertDontSeeHtml('id="subjekLain"');

    // Subjek di luar daftar ditolak; pilihan dari daftar disimpan sebagai teksnya.
    $isi($komponen)->set('subjek', 'sembarang')->set('captcha', $kode())->call('kirim')->assertHasErrors(['subjek' => 'in']);
    $isi(Livewire::test(FormKontak::class))->set('subjek', 'portal')->set('captcha', $kode())->call('kirim')->assertHasNoErrors();
    $this->assertSame('Kendala atau kesalahan di portal ini', PesanKontak::where('email', 'subjek@uji.test')->latest('id')->value('subjek'));

    // "Lainnya": isian tulis sendiri muncul dan wajib diisi.
    $lain = $isi(Livewire::test(FormKontak::class))->set('subjek', 'lainnya')->assertSeeHtml('id="subjekLain"')
      ->set('captcha', $kode())->call('kirim')->assertHasErrors(['subjekLain' => 'required']);
    $lain->set('subjekLain', 'Informasi beasiswa daerah')->set('captcha', $kode())->call('kirim')->assertHasNoErrors();
    $this->assertSame('Informasi beasiswa daerah', PesanKontak::where('email', 'subjek@uji.test')->latest('id')->value('subjek'));
  }

  public function test_statistik_pengunjung_memakai_angka_terakhir_saat_google_tidak_bisa_dihubungi(): void
  {
    $cache = Cache::store('file');
    $cache->put('statistik_pengunjung_jeda', true, now()->addMinute());
    $cache->forever('statistik_pengunjung_terakhir', ['total' => 37005, 'hariIni' => 26, 'online' => 3, 'tanggal' => now(Waktu::TZ)->toDateString()]);

    try {
      // Online tidak ditebak (dulu angka acak), total & hari ini memakai angka terakhir yang berhasil.
      $this->assertSame(['total' => 37005, 'hariIni' => 26, 'online' => null], StatistikPengunjung::ambil());

      // Angka "hari ini" dari hari lain tidak dipakai.
      $cache->forever('statistik_pengunjung_terakhir', ['total' => 37005, 'hariIni' => 26, 'online' => 3, 'tanggal' => '2020-01-01']);
      $this->assertNull(StatistikPengunjung::ambil()['hariIni']);

      Livewire::withoutLazyLoading()->test(\App\Livewire\WidgetStatistik::class)
        ->assertSeeInOrder(['Pengunjung hari ini', '–', 'Total pengunjung', '37.005', 'Online saat ini', '–']);
    } finally {
      $cache->forget('statistik_pengunjung_jeda');
      $cache->forget('statistik_pengunjung_terakhir');
    }
  }

  public function test_statistik_pengunjung_tampil_seketika_dari_cache_lalu_diperbarui(): void
  {
    // Folder cache terpisah supaya angka asli di storage tidak tertimpa.
    config(['cache.stores.file.path' => storage_path('framework/testing/cache-statistik-pengunjung')]);
    Cache::forgetDriver('file');
    $cache = Cache::store('file');
    $tanggal = now(Waktu::TZ)->toDateString();
    $terakhir = ['total' => 37005, 'hariIni' => 26, 'tanggal' => $tanggal, 'online' => 1234, 'onlinePada' => now()->getTimestamp()];

    try {
      // Cache angka kedaluwarsa: angka terakhir langsung dirender bersama halaman, Google dipanggil belakangan (wire:init).
      $cache->forever('statistik_pengunjung_terakhir', $terakhir);
      Livewire::test(\App\Livewire\WidgetStatistik::class)
        ->assertSeeInOrder(['Pengunjung hari ini', '26', 'Total pengunjung', '37.005', 'Online saat ini', '1.234'])
        ->assertSeeHtml('wire:init="segarkan"');

      // Semua angka masih segar: tidak ada request susulan.
      $cache->put('statistik_pengunjung_total', 37005, now()->addHour());
      $cache->put("statistik_pengunjung_hari_$tanggal", 26, now()->addHour());
      $cache->put('statistik_pengunjung_online', 1234, now()->addHour());
      Livewire::test(\App\Livewire\WidgetStatistik::class)->assertSee('1.234')->assertDontSeeHtml('wire:init');

      // Angka online lebih dari 30 menit lalu tidak ditampilkan; "…" selagi menunggu pembaruan.
      $cache->flush();
      $cache->forever('statistik_pengunjung_terakhir', ['onlinePada' => now()->subHour()->getTimestamp()] + $terakhir);
      Livewire::test(\App\Livewire\WidgetStatistik::class)
        ->assertSeeInOrder(['37.005', 'Online saat ini', '…'])->assertDontSee('1.234');

      // Google sedang jeda: tidak ada pembaruan, online "–" (tidak ditebak), segarkan() tidak menunggu Google.
      $cache->put('statistik_pengunjung_jeda', true, now()->addMinute());
      $widget = Livewire::test(\App\Livewire\WidgetStatistik::class)
        ->assertDontSeeHtml('wire:init')->assertSeeInOrder(['Online saat ini', '–'])
        ->call('segarkan');
      $this->assertMatchesRegularExpression('/26.*37\.005.*Online saat ini.*–/s', $widget->html());
    } finally {
      $cache->flush();
      Cache::forgetDriver('file');
    }
  }

  public function test_batas_wilayah_tersedia_untuk_setiap_kecamatan_dan_kelurahan(): void
  {
    $geo = DataDemografi::geometri();

    foreach (Kecamatan::all() as $k) {
      $this->assertNotEmpty($geo['kecamatan'][$k->kode]['d'] ?? null, "Batas kecamatan {$k->nama} tidak ada");
    }
    foreach (Kelurahan::all() as $k) {
      $this->assertArrayHasKey($k->kode, $geo['kelurahan'], "Kelurahan {$k->nama} tidak ada di data peta");
    }
    // Data awal BPS: 11 kecamatan, 65 kelurahan, jumlah luas kelurahan = luas kecamatan.
    $this->assertSame(11, Kecamatan::count());
    $this->assertSame(65, Kelurahan::count());
    foreach (Kecamatan::with('kelurahan')->get() as $k) {
      $this->assertEqualsWithDelta($k->luas_km2, $k->kelurahan->sum('luas_km2'), 0.01, "Luas {$k->nama}");
    }
  }

  public function test_peta_demografi_beranda_dan_halaman_detail_hanya_luas_wilayah(): void
  {
    $this->get('/')->assertOk()
      ->assertSee('Demografi')->assertSee('Luas per kecamatan')->assertSee('270,14')
      ->assertDontSee('Penduduk per kecamatan')
      ->assertSee('/profil/demografi?kecamatan=74.71.04', false);

    // Belum memilih: ajakan memilih, tanpa tabel kelurahan.
    $this->get('/profil/demografi')->assertOk()->assertSee('Pilih satu kecamatan')->assertSee('Kecamatan terluas')->assertDontSee('Kelurahan di Kecamatan');

    // Lewat URL: Poasia dengan Wundumbatu yang belum punya batas di data peta; hanya luas, tanpa kolom penduduk.
    $this->get('/profil/demografi?kecamatan=74.71.04')->assertOk()
      ->assertSee('Kelurahan di Kecamatan Poasia')->assertSeeInOrder(['Rahandouna', '9,12', '24,3%'])
      ->assertSee('Wundumbatu')->assertSee('belum di peta')->assertDontSee('Penduduk');

    // Lewat Livewire; kode tak dikenal diabaikan.
    Livewire::test(Demografi::class)->call('pilih', '74.71.05')->assertSet('kecamatan', '74.71.05')->assertSee('Kemaraya')
      ->call('pilih', '99.99')->assertSet('kecamatan', '')->assertSee('Pilih satu kecamatan');
  }

  public function test_admin_hanya_memperbarui_luas_dan_sumber(): void
  {
    $this->masukAdmin();
    $kadia = Kecamatan::where('kode', '74.71.08')->firstOrFail();

    Livewire::test(AdminDemografi::class)
      ->set('sumber', 'Kantor Pertanahan Kota Kendari, Kota Kendari Dalam Angka 2026')->call('simpanSumber')->assertHasNoErrors()
      ->call('ubah', $kadia->id)->assertSet('luas_km2', '6.56')
      ->set('luas_km2', 'bukan angka')->call('simpan')->assertHasErrors(['luas_km2'])
      ->set('luas_km2', '6.6')->call('simpan')->assertHasNoErrors()->assertDispatched('toast');

    $this->assertSame(6.6, $kadia->fresh()->luas_km2);

    $kelurahan = $kadia->kelurahan()->firstOrFail();
    Livewire::test(DemografiKelurahan::class, ['id' => $kadia->id])
      ->call('ubah', $kelurahan->id)->set('luas_km2', '1.23')->call('simpan')->assertHasNoErrors();
    $this->assertSame(1.23, $kelurahan->fresh()->luas_km2);

    $this->get('/profil/demografi?kecamatan=74.71.08')->assertSee('6,60')->assertSee('1,23')->assertSee('Kota Kendari Dalam Angka 2026');

    // Kecamatan tidak bisa dihapus dari admin.
    Livewire::test(AdminDemografi::class)->call('konfirmasiHapus', $kadia->id)->assertForbidden();
  }

  public function test_form_kontak_validasi_captcha_jebakan_dan_kotak_masuk_admin(): void
  {
    RateLimiter::clear('kontak:ip:127.0.0.1');
    $kode = fn () => Captcha::kode(FormKontak::class);

    $komponen = Livewire::test(FormKontak::class)
      ->call('kirim')->assertHasErrors(['nama' => 'required', 'email' => 'required', 'subjek' => 'required', 'pesan' => 'required', 'captcha' => 'required'])
      ->set('nama', 'Warga Uji')->set('email', 'warga@uji.test')->set('telepon', 'abc')->set('subjek', 'lainnya')->set('subjekLain', 'Jalan rusak')
      ->set('pesan', 'Jalan di depan rumah saya berlubang besar, mohon ditindaklanjuti.')
      ->set('captcha', 'SALAH')->call('kirim')->assertHasErrors(['telepon']);

    $komponen->set('telepon', '0812-3456-7890')->set('captcha', 'SALAH')->call('kirim')->assertHasErrors(['captcha']);
    $this->assertFalse(PesanKontak::where('email', 'warga@uji.test')->exists());

    $komponen->set('captcha', strtolower($kode()))->call('kirim')->assertHasNoErrors()->assertSet('terkirim', true)->assertSee('sudah kami terima');
    $pesan = PesanKontak::where('email', 'warga@uji.test')->firstOrFail();
    $this->assertSame('0812-3456-7890', $pesan->telepon);
    $this->assertSame('Jalan rusak', $pesan->subjek);
    $this->assertNull($pesan->dibaca_pada);

    // Isian jebakan terisi: tampak terkirim, tetapi tidak disimpan.
    Livewire::test(FormKontak::class)
      ->set('nama', 'Bot')->set('email', 'bot@uji.test')->set('subjek', 'saran')->set('pesan', 'Kunjungi situs kami sekarang juga.')
      ->set('situs', 'https://spam.test')->set('captcha', $kode())->call('kirim')->assertSet('terkirim', true);
    $this->assertFalse(PesanKontak::where('email', 'bot@uji.test')->exists());

    // Kotak masuk admin: lencana menu, baca = ditandai dibaca, tandai belum dibaca, hapus.
    $this->masukAdmin();
    $this->assertGreaterThanOrEqual(1, PesanKontak::belumDibaca());
    $this->get(route('admin.pesan'))->assertOk()->assertSee('Jalan rusak')->assertSee('Baru');

    Livewire::test(Pesan::class)->call('baca', $pesan->id)->assertSee('Jalan di depan rumah saya berlubang besar')->assertSee('mailto:warga@uji.test', false);
    $this->assertNotNull($pesan->fresh()->dibaca_pada);

    Livewire::test(Pesan::class)->call('tandaiBelumDibaca', $pesan->id)->assertDispatched('toast');
    $this->assertNull($pesan->fresh()->dibaca_pada);

    Livewire::test(Pesan::class)->call('konfirmasiHapus', $pesan->id)->call('hapus');
    $this->assertNull(PesanKontak::find($pesan->id));
  }
}
