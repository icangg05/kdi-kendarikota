<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\Agenda as HalamanAgenda;
use App\Livewire\Pages\Pengumuman as HalamanPengumuman;
use App\Models\Agenda;
use App\Models\Pengumuman;
use App\Support\Porprov;
use App\Support\Teks;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman /event/agenda dan /event/pengumuman. Memakai database dev (rollback). */
class AgendaPengumumanTest extends TestCase
{
  use DatabaseTransactions;

  public function test_kedua_halaman_terbuka(): void
  {
    $this->get('/event/agenda')->assertOk()->assertSee('Agenda');
    $this->get('/event/pengumuman')->assertOk()->assertSee('Pengumuman');
  }

  public function test_agenda_mendatang_dulu_lalu_terlaksana(): void
  {
    $kode = 'UJI' . uniqid();
    $besok = now(Porprov::TZ)->addDay()->toDateString();
    Agenda::create(['nama' => "Rapat $kode mendatang", 'deskripsi' => 'Uji', 'tanggal' => $besok, 'lokasi' => 'Aula Samaturu']);
    Agenda::create(['nama' => "Apel $kode lalu", 'deskripsi' => 'Uji', 'tanggal' => '2020-03-02', 'lokasi' => 'Kantor Camat']);

    Livewire::test(HalamanAgenda::class)
      ->set('cari', $kode)
      ->assertViewHas('waktuAktif', 'mendatang')
      ->assertSee("Rapat $kode mendatang")
      ->assertSee('Besok')
      ->assertDontSee("Apel $kode lalu")
      ->set('waktu', 'terlaksana')
      ->assertSee("Apel $kode lalu")
      ->assertSee('Senin, 2 Maret 2020')
      ->assertDontSee("Rapat $kode mendatang");
  }

  public function test_tanpa_agenda_mendatang_langsung_tab_terlaksana_dengan_status(): void
  {
    Agenda::where('tanggal', '>=', now(Porprov::TZ)->toDateString())->delete(); // dibatalkan oleh rollback
    $kode = 'UJI' . uniqid();
    Agenda::create(['nama' => "Apel $kode", 'deskripsi' => 'Uji', 'tanggal' => now(Porprov::TZ)->subDay()->toDateString(), 'lokasi' => 'Kantor Camat']);

    Livewire::test(HalamanAgenda::class)
      ->assertViewHas('waktuAktif', 'terlaksana')
      ->assertSee('Belum ada agenda mendatang.')
      ->assertSee("Apel $kode");
  }

  public function test_tab_tidak_berpindah_karena_pencarian(): void
  {
    $kode = 'UJI' . uniqid();
    Agenda::create(['nama' => "Rapat besok", 'deskripsi' => 'Uji', 'tanggal' => now(Porprov::TZ)->addDay()->toDateString(), 'lokasi' => 'Aula']);
    Agenda::create(['nama' => "Apel $kode", 'deskripsi' => 'Uji', 'tanggal' => '2020-03-02', 'lokasi' => 'Kantor Camat']);

    // Hasil hanya ada di Terlaksana: tab tetap Mendatang dan status kosong menawarkan hasil di tab lain.
    Livewire::test(HalamanAgenda::class)
      ->set('cari', $kode)
      ->assertViewHas('waktuAktif', 'mendatang')
      ->assertSee('Ada 1 hasil di agenda terlaksana.')
      ->assertSee('Lihat hasil di Terlaksana');
  }

  public function test_agenda_terlaksana_disaring_per_tahun(): void
  {
    $kode = 'UJI' . uniqid();
    Agenda::create(['nama' => "Rapat $kode lama", 'deskripsi' => 'Uji', 'tanggal' => '2019-05-01', 'lokasi' => 'Aula']);
    Agenda::create(['nama' => "Rapat $kode baru", 'deskripsi' => 'Uji', 'tanggal' => '2020-05-01', 'lokasi' => 'Aula']);

    Livewire::test(HalamanAgenda::class)
      ->set('cari', $kode)
      ->set('waktu', 'terlaksana')
      ->set('tahun', '2019')
      ->assertSee("Rapat $kode lama")
      ->assertDontSee("Rapat $kode baru")
      ->set('tahun', '1999') // tahun yang tidak ada diabaikan
      ->assertSee("Rapat $kode baru");
  }

  public function test_pengumuman_dicari_dan_disaring_per_sumber(): void
  {
    $kode = 'UJI' . uniqid();
    Pengumuman::create(['judul' => "Jadwal $kode", 'link' => 'dokumen/jadwal.pdf', 'sumber' => 'Dinas Uji Satu', 'tanggal' => now()]);
    Pengumuman::create(['judul' => "Hasil $kode", 'link' => 'https://drive.google.com/file/d/uji/view', 'sumber' => 'Dinas Uji Dua', 'tanggal' => now()->subDay()]);

    Livewire::test(HalamanPengumuman::class)
      ->set('cari', $kode)
      ->assertSee("Jadwal $kode")
      ->assertSee("Hasil $kode")
      ->assertSee(asset('storage/dokumen/jadwal.pdf'))
      ->assertSee('Google Drive')
      ->set('sumber', 'dinas uji dua')
      ->assertSee("Hasil $kode")
      ->assertDontSee("Jadwal $kode")
      ->call('tampilkanSemua')
      ->assertSet('cari', '')
      ->assertSet('sumber', '');
  }

  public function test_teks_dirapikan_untuk_tampilan(): void
  {
    $this->assertSame('Kantor Camat Baruga', Teks::judul("  kantor Camat Baruga. "));
    $this->assertSame('Memantau pohon yang berpotensi bahaya.', Teks::kalimat("memantau pohon\nyang  berpotensi bahaya "));
    $this->assertSame('HUT (ke-21).', Teks::kalimat('HUT ( ke-21) .'));
  }

  public function test_hero_beranda_menampilkan_agenda_dan_pengumuman_terakhir_menurut_tanggal(): void
  {
    // Tanpa agenda mendatang: kartu hero menampilkan agenda terakhir yang tercatat (bukan kosong).
    \App\Models\Agenda::where('tanggal', '>=', now(Porprov::TZ)->toDateString())->delete();
    $kode = 'UJI' . uniqid();
    Agenda::create(['nama' => "Apel $kode terakhir", 'deskripsi' => 'Uji', 'tanggal' => now(Porprov::TZ)->subDay()->toDateString(), 'lokasi' => 'Kantor Camat']);
    Pengumuman::create(['judul' => "Pengumuman $kode baru", 'link' => 'https://contoh.test/a.pdf', 'sumber' => 'Diskominfo', 'tanggal' => now()->addMinute()]);

    $this->get('/')->assertOk()
      ->assertSee('Agenda terakhir')->assertSee("Apel $kode terakhir")
      ->assertSee("Pengumuman $kode baru");

    // Ada agenda mendatang (lebih dari 7 hari pun): yang terdekat tampil.
    Agenda::create(['nama' => "Rapat $kode terdekat", 'deskripsi' => 'Uji', 'tanggal' => now(Porprov::TZ)->addDays(20)->toDateString(), 'lokasi' => 'Aula']);
    $this->get('/')->assertSee('Agenda terdekat')->assertSee("Rapat $kode terdekat");
  }
}
