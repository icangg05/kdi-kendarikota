<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Ipkd\Dokumen;
use App\Livewire\Admin\Ipkd\LaporanKeuangan;
use App\Models\DokumenIPKD;
use App\Models\LaporanKeuangan as ModelLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Form & daftar Laporan keuangan (panel IPKD): unggah berkas sendiri, satu dokumen IPKD hanya untuk satu laporan,
 * saringan sumber berkas, dan saringan pilih-cari (juga di Dokumen IPKD).
 */
class LaporanKeuanganFormTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('public');
    $this->actingAs(User::create(['name' => 'Uji LK', 'email' => uniqid('lk') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ipkd']));
  }

  private function ipkd(string $judul): DokumenIPKD
  {
    return DokumenIPKD::create(['judul' => $judul, 'tahun_pelaporan' => 2025, 'tgl_disahkan' => '2025-03-01', 'lampiran' => 'ipkd/' . uniqid() . '.pdf']);
  }

  public function test_unggah_berkas_sendiri_tersimpan(): void
  {
    $judul = 'LK Unggah ' . uniqid();

    // Kedua blok sumber berkunci: tanpa wire:key, Livewire menambal pilihan dokumen IPKD (Alpine pilihCari) menjadi
    // kotak unggah dan berkas tidak terunggah di peramban.
    $komponen = Livewire::test(LaporanKeuangan::class)->call('tambah')->assertSeeHtml('wire:key="sumber-ipkd"')
      ->set('sumber', 'unggah')->assertSeeHtml('wire:key="sumber-unggah"')
      ->set('berkasBaru', UploadedFile::fake()->create('lkpd-2025.pdf', 200, 'application/pdf'))
      ->set('jenis', 'lkpd')->set('judulLaporan', $judul)->set('tahun_anggaran', '2025')
      ->call('simpan')->assertHasNoErrors();

    $lk = ModelLaporan::where('judul', $judul)->firstOrFail();
    $this->assertNull($lk->dokumen_ipkd_id);
    Storage::disk('public')->assertExists($lk->lampiran);
  }

  /**
   * Folder tujuan tidak bisa ditulis (kejadian nyata: storage/app/public/laporan-keuangan milik root). Dulu laporan tetap
   * tersimpan dengan path berkas yang tidak ada ("Berkas belum tersedia") tanpa pesan apa pun.
   */
  public function test_berkas_gagal_ditulis_tidak_menyimpan_laporan(): void
  {
    Exceptions::fake();
    $disk = Storage::disk('public');
    $disk->makeDirectory('laporan-keuangan');
    chmod($disk->path('laporan-keuangan'), 0555);
    $judul = 'LK Gagal Tulis ' . uniqid();

    try {
      Livewire::test(LaporanKeuangan::class)->call('tambah')->set('sumber', 'unggah')
        ->set('berkasBaru', UploadedFile::fake()->create('lkpd.pdf', 50, 'application/pdf'))
        ->set('jenis', 'lkpd')->set('judulLaporan', $judul)->set('tahun_anggaran', '2025')
        ->call('simpan')
        ->assertHasErrors('berkasBaru')->assertSet('formTerbuka', true);
    } finally {
      chmod($disk->path('laporan-keuangan'), 0755);
    }

    $this->assertFalse(ModelLaporan::where('judul', $judul)->exists());
    Exceptions::assertReported(fn (\RuntimeException $e) => str_contains($e->getMessage(), 'laporan-keuangan'));
  }

  public function test_satu_dokumen_ipkd_hanya_untuk_satu_laporan(): void
  {
    $dok = $this->ipkd('IPKD Dipakai ' . uniqid());
    $bebas = $this->ipkd('IPKD Bebas ' . uniqid());
    $lama = ModelLaporan::create(['jenis' => 'lkpd', 'judul' => 'LK Pemakai ' . uniqid(), 'tahun_anggaran' => '2025', 'dokumen_ipkd_id' => $dok->id]);
    $adaDiPilihan = fn (DokumenIPKD $d) => fn ($grup) => $grup->flatten()->contains('id', $d->id);

    // Form baru: dokumen yang sudah dipakai tidak ditawarkan; memilihnya langsung ditolak tanpa mengisi judul.
    $komponen = Livewire::test(LaporanKeuangan::class)->call('tambah')
      ->assertViewHas('pilihanIpkd', fn ($g) => ! $adaDiPilihan($dok)($g) && $adaDiPilihan($bebas)($g))
      ->set('dokumenIpkdId', (string) $dok->id)
      ->assertHasErrors('dokumenIpkdId')->assertSet('judulLaporan', '');
    $this->assertStringContainsString($lama->judul, $komponen->errors()->first('dokumenIpkdId'));

    // Tetap ditolak saat disimpan (mis. dokumen dipakai admin lain setelah form dibuka).
    $komponen->set('jenis', 'apbd')->set('judulLaporan', 'LK Ganda')->set('tahun_anggaran', '2025')
      ->call('simpan')->assertHasErrors('dokumenIpkdId');
    $this->assertSame(1, ModelLaporan::where('dokumen_ipkd_id', $dok->id)->count());

    // Dokumen lain boleh.
    $komponen->set('dokumenIpkdId', (string) $bebas->id)->assertHasNoErrors('dokumenIpkdId')
      ->set('jenis', 'apbd')->call('simpan')->assertHasNoErrors();
    $this->assertSame(1, ModelLaporan::where('dokumen_ipkd_id', $bebas->id)->count());

    // Laporan pemakai sendiri tetap bisa disimpan ulang dengan dokumennya.
    Livewire::test(LaporanKeuangan::class)->call('ubah', $lama->id)
      ->assertViewHas('pilihanIpkd', $adaDiPilihan($dok))
      ->call('simpan')->assertHasNoErrors();
  }

  public function test_saring_sumber_berkas_dan_saringan_pilih_cari(): void
  {
    $kode = 'LkSumber' . uniqid();
    ModelLaporan::create(['jenis' => 'lkpd', 'judul' => "$kode dari ipkd", 'tahun_anggaran' => '2025', 'dokumen_ipkd_id' => $this->ipkd("$kode sumber")->id]);
    ModelLaporan::create(['jenis' => 'apbd', 'judul' => "$kode unggahan", 'tahun_anggaran' => '2025', 'lampiran' => 'laporan-keuangan/uji.pdf']);

    $komponen = Livewire::test(LaporanKeuangan::class)->set('cari', $kode)
      ->assertSeeHtml('id="saring-tahun-panel"')->assertSeeHtml('id="saring-jenis-panel"')->assertSeeHtml('id="saring-sumber-panel"')
      ->assertSee("$kode dari ipkd")->assertSee("$kode unggahan");

    $komponen->set('saringSumber', 'ipkd')->assertSee("$kode dari ipkd")->assertDontSee("$kode unggahan");
    $komponen->set('saringSumber', 'unggah')->assertSee("$kode unggahan")->assertDontSee("$kode dari ipkd")
      // Tambah laporan saat saringan "Unggahan" aktif: form langsung ke sumber unggah.
      ->call('tambah')->assertSet('sumber', 'unggah')->call('tutup');
    $komponen->set('saringSumber', 'lain')->assertSee("$kode dari ipkd")->assertSee("$kode unggahan");
    $komponen->set('saringSumber', 'ipkd')->call('resetFilter')->assertSet('saringSumber', '');

    Livewire::test(Dokumen::class)->assertSeeHtml('id="saring-tahun-panel"');
  }
}
