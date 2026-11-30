<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\TabelInformasi;
use App\Models\Arsip;
use App\Models\Download;
use App\Models\Perda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman dokumen Arsip/Perda/Statistik (komponen TabelInformasi). Memakai database dev (rollback). */
class TabelInformasiTest extends TestCase
{
  use DatabaseTransactions;

  public function test_jenis_tidak_dikenal_404(): void
  {
    Livewire::test(TabelInformasi::class, ['jenis' => 'tidak-ada'])->assertStatus(404);
  }

  public function test_pencarian_di_server_dan_kembali_ke_halaman_1(): void
  {
    $kode = 'UJI' . uniqid();
    Arsip::create(['judul' => "Arsip $kode", 'sumber' => 'Uji', 'link' => 'dokumen/uji.pdf', 'release' => now()]);

    Livewire::withQueryParams(['page' => 3])
      ->test(TabelInformasi::class, ['jenis' => 'arsip'])
      ->set('cari', $kode)
      ->assertSee("Arsip $kode")
      ->assertSee(asset('storage/dokumen/uji.pdf'))
      ->assertSeeHtml('>1</span> dokumen')
      ->assertSee('PDF')
      ->assertSet('paginators.page', 1);
  }

  public function test_perda_dicari_dari_nomor_atau_tentang(): void
  {
    $kode = 'UJI' . uniqid();
    Perda::create(['no_perda' => "Nomor 99 $kode", 'tentang' => 'Hal Lain', 'tanggal' => now()]);
    Perda::create(['no_perda' => 'Nomor 98', 'tentang' => "Tentang $kode", 'tanggal' => now()]);

    Livewire::test(TabelInformasi::class, ['jenis' => 'peraturan-daerah'])
      ->set('cari', $kode)
      ->assertSeeHtml('>2</span> perda');
  }

  public function test_hitung_unduhan_sekali_per_cookie(): void
  {
    $dok = Download::create(['judul' => 'Uji', 'deskripsi' => 'Uji', 'tanggal' => now(), 'download' => 5, 'link' => 'https://contoh.test/a.pdf']);

    $kode = \App\Support\Samaran::kode($dok->id, Download::class);
    Livewire::test(TabelInformasi::class, ['jenis' => 'statistik'])->call('hitungUnduhan', $kode);
    $this->assertSame(6, $dok->fresh()->download);

    Livewire::withCookies(['diunduh_' . $kode => '1'])
      ->test(TabelInformasi::class, ['jenis' => 'statistik'])
      ->call('hitungUnduhan', $kode);
    $this->assertSame(6, $dok->fresh()->download);

    // Kode tidak sah / ID mentah diabaikan.
    Livewire::test(TabelInformasi::class, ['jenis' => 'statistik'])->call('hitungUnduhan', (string) $dok->id)->call('hitungUnduhan', 'zzzzzz');
    $this->assertSame(6, $dok->fresh()->download);
  }

  public function test_hitung_unduhan_hanya_di_statistik(): void
  {
    $dok = Download::create(['judul' => 'Uji', 'deskripsi' => 'Uji', 'tanggal' => now(), 'download' => 5, 'link' => 'https://contoh.test/a.pdf']);

    Livewire::test(TabelInformasi::class, ['jenis' => 'arsip'])->call('hitungUnduhan', \App\Support\Samaran::kode($dok->id, Download::class));
    $this->assertSame(5, $dok->fresh()->download);
  }

  public function test_jenis_terkunci(): void
  {
    $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

    Livewire::test(TabelInformasi::class, ['jenis' => 'arsip'])->set('jenis', 'statistik');
  }

  public function test_perda_urut_tahun_nomor_tanpa_ganda_dan_menaut_jdih(): void
  {
    $kode = 'UJI' . uniqid();
    Perda::create(['no_perda' => 'Nomor 3 Tahun 2014', 'tentang' => "Lama $kode", 'tanggal' => now()]);
    Perda::create(['no_perda' => 'Nomor 7 Tahun 2015', 'tentang' => "Baru $kode Dan Lain ", 'tanggal' => now()]);
    Perda::create(['no_perda' => 'Nomor 7 Tahun 2015', 'tentang' => "Baru $kode Dan Lain", 'tanggal' => now()->subDay()]);

    Livewire::test(TabelInformasi::class, ['jenis' => 'peraturan-daerah'])
      ->set('cari', "perda $kode")
      ->assertSeeHtml('>2</span> perda')
      ->assertSeeInOrder(["Baru $kode dan Lain", "Lama $kode"])
      ->assertSee('Naskah lengkap ada di')
      ->assertSee(TabelInformasi::JDIH)
      ->assertSee('Peraturan Daerah Kota Kendari Nomor 7 Tahun 2015');
  }

  public function test_arsip_sumber_bkad_bpkad_digabung_dan_ppid_untuk_dokumen_tanpa_berkas(): void
  {
    $kode = 'UJI' . uniqid();
    Arsip::create(['judul' => "Lama $kode", 'sumber' => 'BPKAD Kota Kendari', 'link' => null, 'release' => now()->subYear()]);
    Arsip::create(['judul' => "Baru $kode", 'sumber' => 'BKAD Kota Kendari', 'link' => 'https://drive.google.com/file/d/uji/view', 'release' => now()]);

    Livewire::test(TabelInformasi::class, ['jenis' => 'arsip'])
      ->set('cari', $kode)
      ->set('sumber', 'BKAD/BPKAD Kota Kendari')
      ->assertSeeHtml('>2</span> dokumen dari BKAD/BPKAD Kota Kendari')
      ->assertSeeInOrder(["Baru $kode", "Lama $kode"])
      ->assertSee('Google Drive')
      ->assertSee('Dokumen belum tersedia')
      ->assertSee(route('menuPPIDFormPermohonan'));
  }

  public function test_statistik_urut_tahun_edisi(): void
  {
    $kode = 'UJI' . uniqid();
    Download::create(['judul' => "Data $kode 2016", 'deskripsi' => '-', 'tanggal' => now(), 'download' => 3, 'link' => 'https://contoh.test/a.pdf']);
    Download::create(['judul' => "Data $kode 2022", 'deskripsi' => '-', 'tanggal' => now()->subYear(), 'download' => 9, 'link' => 'https://contoh.test/b.pdf']);

    Livewire::test(TabelInformasi::class, ['jenis' => 'statistik'])
      ->set('cari', $kode)
      ->assertSeeInOrder(["Data $kode 2022", "Data $kode 2016"])
      ->assertSee('9× diunduh');
  }
}
