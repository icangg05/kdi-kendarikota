<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Arsip;
use App\Livewire\Admin\Portal\Perda;
use App\Livewire\Admin\Portal\Statistik;
use App\Models\Arsip as ModelArsip;
use App\Models\Download;
use App\Models\Perda as ModelPerda;
use App\Models\User;
use App\Support\Tautan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tabel Arsip, Peraturan daerah, Statistik: terbaru dulu (arsip menurut tanggal rilis), aksi ikon selebar kartu di ponsel.
 * Form Arsip, Peraturan daerah, dan Statistik: dokumen bisa diunggah atau berupa tautan.
 */
class TabelDokumenTest extends TestCase
{
  use DatabaseTransactions;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji dokumen', 'email' => uniqid('dok') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_arsip_terbaru_menurut_tanggal_rilis(): void
  {
    $kode = 'ArsipUji' . uniqid();
    // Dibuat berurutan dengan id naik, tetapi rilisnya acak: urutan harus mengikuti rilis, tanpa rilis di akhir.
    ModelArsip::create(['judul' => "$kode tengah", 'sumber' => 'BPS', 'release' => '2024-05-01 08:00:00']);
    ModelArsip::create(['judul' => "$kode tanpa rilis", 'sumber' => 'BPS', 'release' => null]);
    ModelArsip::create(['judul' => "$kode lama", 'sumber' => 'BPS', 'release' => '2019-01-01 08:00:00']);
    ModelArsip::create(['judul' => "$kode terbaru", 'sumber' => 'BPS', 'release' => '2026-11-01 08:00:00']);

    Livewire::test(Arsip::class)->set('cari', $kode)
      ->assertSeeInOrder(["$kode terbaru", "$kode tengah", "$kode lama", "$kode tanpa rilis"])
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen')
      ->assertSeeHtml('<span class="adm-aksi__teks">Ubah</span>')
      ->assertSeeHtml('data-label="Rilis" class="kolom-tanggal"');
  }

  public function test_perda_dan_statistik_terbaru_menurut_tanggal(): void
  {
    $kode = 'DokUji' . uniqid();
    ModelPerda::create(['no_perda' => "$kode-1", 'tentang' => "$kode perda lama", 'tanggal' => '2015-01-01 08:00:00']);
    ModelPerda::create(['no_perda' => "$kode-2", 'tentang' => "$kode perda baru", 'tanggal' => '2026-10-01 08:00:00']);
    Download::create(['judul' => "$kode statistik baru", 'deskripsi' => 'Uji', 'tanggal' => '2026-10-01 08:00:00', 'download' => 0, 'link' => 'https://contoh.test/a']);
    Download::create(['judul' => "$kode statistik lama", 'deskripsi' => 'Uji', 'tanggal' => '2015-01-01 08:00:00', 'download' => 0, 'link' => 'https://contoh.test/b']);

    Livewire::test(Perda::class)->set('cari', $kode)
      ->assertSeeInOrder(["$kode perda baru", "$kode perda lama"])
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen')
      ->assertSeeHtml('<span class="adm-aksi__teks">Hapus</span>');

    Livewire::test(Statistik::class)->set('cari', $kode)
      ->assertSeeInOrder(["$kode statistik baru", "$kode statistik lama"])
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen');

    // Urutan kolom yang diklik tetap berlaku.
    Livewire::test(Statistik::class)->set('cari', $kode)->call('urutkan', 'tanggal')
      ->assertSeeInOrder(["$kode statistik lama", "$kode statistik baru"]);
  }

  public function test_arsip_bisa_unggah_berkas_atau_tautan(): void
  {
    Storage::fake('public');
    $kode = 'ArsipPilih' . uniqid();

    // Bawaan: unggah berkas; tanpa berkas ditolak.
    Livewire::test(Arsip::class)->call('tambah')
      ->assertSet('sumberBerkas', 'unggah')
      ->assertSeeHtml('value="tautan" wire:model.live="sumberBerkas"')
      ->set('judul', "$kode unggah")->set('sumber', 'BPS')
      ->call('simpan')->assertHasErrors(['berkasBaru' => 'required'])
      ->set('berkasBaru', UploadedFile::fake()->create('rekap.pdf', 50, 'application/pdf'))
      ->call('simpan')->assertHasNoErrors();
    $unggah = ModelArsip::where('judul', "$kode unggah")->firstOrFail();
    $this->assertStringStartsWith('dokumen/' . date('Y') . '/', $unggah->link);
    Storage::disk('public')->assertExists($unggah->link);

    // Tautan: wajib URL yang sah.
    Livewire::test(Arsip::class)->call('tambah')
      ->set('judul', "$kode tautan")->set('sumber', 'BPS')->set('sumberBerkas', 'tautan')
      ->assertSeeHtml('id="tautan"')->assertDontSeeHtml('wire:model="berkasBaru"')
      ->set('tautan', 'bukan alamat')->call('simpan')->assertHasErrors(['tautan' => 'url'])
      ->set('tautan', 'https://drive.google.com/file/d/uji/view')->call('simpan')->assertHasNoErrors();
    $this->assertSame('https://drive.google.com/file/d/uji/view', ModelArsip::where('judul', "$kode tautan")->value('link'));

    // Ubah: pilihan mengikuti data; berkas tersimpan tidak wajib diunggah ulang; bisa diganti ke tautan.
    Livewire::test(Arsip::class)->call('ubah', $unggah->id)
      ->assertSet('sumberBerkas', 'unggah')->assertSet('berkasSekarang', $unggah->link)
      ->set('judul', "$kode unggah diubah")->call('simpan')->assertHasNoErrors();
    $this->assertSame($unggah->link, $unggah->fresh()->link);
    Livewire::test(Arsip::class)->call('ubah', $unggah->id)
      ->set('sumberBerkas', 'tautan')->set('tautan', 'https://bps.go.id/rekap')->call('simpan')->assertHasNoErrors();
    $this->assertSame('https://bps.go.id/rekap', $unggah->fresh()->link);
    Livewire::test(Arsip::class)->call('ubah', $unggah->id)->assertSet('sumberBerkas', 'tautan')->assertSet('tautan', 'https://bps.go.id/rekap');
  }

  public function test_statistik_bisa_unggah_berkas_atau_tautan(): void
  {
    Storage::fake('public');
    $kode = 'StatPilih' . uniqid();
    $isi = fn (string $judul) => fn ($t) => $t->set('judul', $judul)->set('deskripsi', 'Uji')->set('tanggal', '2026-11-29T09:00');

    // Bawaan: tautan (seperti sebelumnya).
    $isi("$kode tautan")(Livewire::test(Statistik::class)->call('tambah')->assertSet('sumberBerkas', 'tautan'))
      ->set('tautan', 'https://kendarikota.bps.go.id/data')->call('simpan')->assertHasNoErrors();
    $this->assertSame('https://kendarikota.bps.go.id/data', Download::where('judul', "$kode tautan")->value('link'));

    // Unggah: Excel dan CSV diterima, berkas lain ditolak; disimpan di dokumen/statistik dan terbuka lewat /storage.
    $isi("$kode excel")(Livewire::test(Statistik::class)->call('tambah'))->set('sumberBerkas', 'unggah')
      ->set('berkasBaru', UploadedFile::fake()->create('penduduk.exe', 10, 'application/octet-stream'))
      ->call('simpan')->assertHasErrors('berkasBaru')
      ->set('berkasBaru', UploadedFile::fake()->create('penduduk.xlsx', 20, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
      ->call('simpan')->assertHasNoErrors();
    $excel = Download::where('judul', "$kode excel")->value('link');
    $this->assertStringStartsWith('dokumen/statistik/', $excel);
    Storage::disk('public')->assertExists($excel);
    $this->assertSame(asset('storage/' . $excel), Tautan::dokumen($excel));

    $csv = UploadedFile::fake()->createWithContent('penduduk.csv', "kecamatan,jumlah\nMandonga,40000\n");
    $isi("$kode csv")(Livewire::test(Statistik::class)->call('tambah'))->set('sumberBerkas', 'unggah')
      ->set('berkasBaru', $csv)->call('simpan')->assertHasNoErrors();
    $this->assertStringEndsWith('.csv', Download::where('judul', "$kode csv")->value('link'));
  }

  public function test_perda_bisa_unggah_naskah_atau_tautan(): void
  {
    Storage::fake('public');
    $kode = 'PerdaPilih' . uniqid();
    $isi = fn ($t, string $nomor) => $t->set('no_perda', $nomor)->set('tentang', "$kode $nomor")->set('tanggal', '2026-11-29T09:00');

    // Bawaan: tautan (seperti sebelumnya), wajib URL.
    $isi(Livewire::test(Perda::class)->call('tambah')->assertSet('sumberBerkas', 'tautan'), 'Nomor 1 Tahun 2026')
      ->call('simpan')->assertHasErrors(['tautan' => 'required'])
      ->set('tautan', 'https://jdih.kendarikota.go.id/perda-1-2026.pdf')->call('simpan')->assertHasNoErrors();
    $this->assertSame('https://jdih.kendarikota.go.id/perda-1-2026.pdf', ModelPerda::where('tentang', "$kode Nomor 1 Tahun 2026")->value('link'));

    // Unggah: hanya PDF; disimpan di dokumen/perda dan terbuka lewat /storage. Nama berkas panjang muat (kolom 255).
    $isi(Livewire::test(Perda::class)->call('tambah'), 'Nomor 2 Tahun 2026')->set('sumberBerkas', 'unggah')
      ->set('berkasBaru', UploadedFile::fake()->create('naskah.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))
      ->call('simpan')->assertHasErrors('berkasBaru')
      ->set('berkasBaru', UploadedFile::fake()->create(str_repeat('Peraturan Daerah Kota Kendari ', 5) . '.pdf', 30, 'application/pdf'))
      ->call('simpan')->assertHasNoErrors();
    $naskah = ModelPerda::where('tentang', "$kode Nomor 2 Tahun 2026")->firstOrFail();
    $this->assertStringStartsWith('dokumen/perda/', $naskah->link);
    $this->assertGreaterThan(130, strlen($naskah->link));
    Storage::disk('public')->assertExists($naskah->link);
    $this->assertSame(asset('storage/' . $naskah->link), Tautan::dokumen($naskah->link));

    // Ubah: naskah tersimpan tidak wajib diunggah ulang.
    Livewire::test(Perda::class)->call('ubah', $naskah->id)
      ->assertSet('sumberBerkas', 'unggah')->assertSet('berkasSekarang', $naskah->link)
      ->set('tentang', "$kode diubah")->call('simpan')->assertHasNoErrors();
    $this->assertSame($naskah->link, $naskah->fresh()->link);
  }
}
