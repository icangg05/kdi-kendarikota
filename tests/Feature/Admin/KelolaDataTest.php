<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Jabatan;
use App\Livewire\Admin\Portal\Pengaturan;
use App\Livewire\Admin\Portal\Pengumuman;
use App\Livewire\Admin\Portal\PengumumanForm;
use App\Livewire\Admin\Portal\Youtube;
use App\Livewire\Admin\Ppid\Dokumen;
use App\Livewire\Admin\Ppid\Permohonan;
use App\Models\DokumenPPID;
use App\Models\Jabatan as ModelJabatan;
use App\Models\Pengaturan as ModelPengaturan;
use App\Models\Pengumuman as ModelPengumuman;
use App\Models\PermohonanInformasi;
use App\Models\User;
use App\Models\Youtube as ModelYoutube;
use App\Support\BatasUnggah;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Alur kelola data di panel admin Livewire: tambah/ubah/hapus, unggah gambar ke WebP, batas data per peran. */
class KelolaDataTest extends TestCase
{
  use DatabaseTransactions;

  private function masuk(string $role): User
  {
    $user = User::create(['name' => "Uji $role", 'email' => uniqid($role) . '@uji.test', 'password' => 'rahasia123', 'role' => $role]);
    $this->actingAs($user);

    return $user;
  }

  public function test_pengumuman_tambah_dengan_gambar_ubah_lalu_hapus(): void
  {
    Storage::fake('public');
    $this->masuk('admin-kendarikota');

    Livewire::test(PengumumanForm::class)
      ->set('judul', 'Pengumuman Uji Admin')
      ->set('link', 'https://contoh.test/dokumen.pdf')
      ->set('sumber', 'Diskominfo')
      ->set('tanggal', '2026-11-27T09:00')
      ->set('gambarBaru', UploadedFile::fake()->image('poster.jpg', 1200, 800))
      ->call('simpan')
      ->assertHasNoErrors()
      ->assertRedirect(route('admin.pengumuman'));

    $data = ModelPengumuman::where('judul', 'Pengumuman Uji Admin')->firstOrFail();
    // Nama asli + "_" + unix timestamp; gambar dikompres ke WebP.
    $this->assertMatchesRegularExpression('#^pengumuman/poster_\d{10}\.webp$#', $data->gambar);
    Storage::disk('public')->assertExists($data->gambar);

    Livewire::test(PengumumanForm::class, ['id' => $data->id])
      ->assertSet('judul', 'Pengumuman Uji Admin')
      ->set('sumber', 'BPKAD')
      ->call('simpan')
      ->assertHasNoErrors();
    $this->assertSame('BPKAD', $data->fresh()->sumber);

    Livewire::test(Pengumuman::class)
      ->call('konfirmasiHapus', $data->id)
      ->assertSee('Pengumuman Uji Admin')
      ->call('hapus');
    $this->assertNull(ModelPengumuman::find($data->id));
  }

  public function test_validasi_wajib_isi(): void
  {
    $this->masuk('admin-kendarikota');

    Livewire::test(PengumumanForm::class)
      ->set('tanggal', '')
      ->call('simpan')
      ->assertHasErrors(['judul' => 'required', 'link' => 'required', 'sumber' => 'required', 'tanggal' => 'required'])
      ->assertNoRedirect();
  }

  public function test_jabatan_baru_di_urutan_terakhir_dan_bisa_dinaikkan(): void
  {
    $this->masuk('admin-kendarikota');

    Livewire::test(Jabatan::class)->call('tambah')->set('nama', 'Jabatan Uji Terakhir')->call('simpan')->assertHasNoErrors();

    $baru = ModelJabatan::where('nama', 'Jabatan Uji Terakhir')->firstOrFail();
    $this->assertSame((int) ModelJabatan::max('sort'), (int) $baru->sort);

    $sebelum = ModelJabatan::orderBy('sort')->orderBy('id')->pluck('id')->all();
    Livewire::test(Jabatan::class)->call('pindah', $baru->id, -1);
    $sesudah = ModelJabatan::orderBy('sort')->orderBy('id')->pluck('id')->all();

    $this->assertSame(array_search($baru->id, $sebelum) - 1, array_search($baru->id, $sesudah));
  }

  public function test_video_youtube_tanpa_centang_beranda_dan_id_divalidasi(): void
  {
    $this->masuk('admin-kendarikota');
    Http::fake(['www.youtube.com/*' => Http::response('')]);

    // Daftar: tidak ada sakelar beranda; video terbaru ditandai "Beranda", aksi ikon selebar kartu di ponsel.
    $halaman = Livewire::test(Youtube::class)
      ->assertDontSeeHtml('alihBeranda')
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--video')
      ->assertSeeHtml('<span class="adm-aksi__teks">Ubah</span>');
    $this->assertSame(ModelYoutube::beranda()->pluck('id')->all(), $halaman->viewData('idBeranda'));

    // Form: pratinjau langsung, tanpa sakelar; tautan/ID yang tidak dikenali ditolak.
    Livewire::test(Youtube::class)->call('tambah')
      ->assertSeeHtml('pratinjauYoutube(')
      ->assertDontSeeHtml('tampil_beranda')
      ->set('link', 'https://www.youtube.com/watch?v=pendek')->call('simpan')->assertHasErrors('link')
      ->set('link', 'https://youtu.be/AbCdEfGhIjK')->set('judul', 'Video Uji Admin')->call('simpan')->assertHasNoErrors();
    $this->assertSame('AbCdEfGhIjK', ModelYoutube::where('judul', 'Video Uji Admin')->value('link'));
  }

  public function test_form_video_mengisi_judul_tanggal_deskripsi_dari_youtube_tanpa_menimpa_ketikan_admin(): void
  {
    $this->masuk('admin-kendarikota');
    Http::fake([
      'www.youtube.com/oembed*' => fn ($r) => Http::response(['title' => 'Judul ' . substr($r['url'], -11)]),
      // 23.30 UTC = 07.30 WITA keesokan harinya.
      'www.youtube.com/watch*' => fn ($r) => Http::response('<meta itemprop="datePublished" content="2026-11-29T23:30:00+00:00">'
        . '<script>var x = {"videoDetails":{"shortDescription":"Deskripsi ' . $r['v'] . '"}};</script>'),
    ]);

    // Pratinjau memastikan video ada, lalu memanggil isiDariYoutube (x-effect).
    $form = Livewire::test(Youtube::class)->call('tambah')->assertSeeHtml('$wire.isiDariYoutube(id)')
      ->set('link', 'https://youtu.be/AbCdEfGhIjK')->call('isiDariYoutube', 'AbCdEfGhIjK')
      ->assertSet('judul', 'Judul AbCdEfGhIjK')->assertSet('tanggal', '2026-11-30')->assertSet('deskripsi', 'Deskripsi AbCdEfGhIjK');

    // Tautan diganti ke video lain: isian otomatis ikut berganti, ketikan admin tetap.
    $form->set('judul', 'Judul ketikan admin')
      ->set('link', 'ZyXwVuTsRqP')->call('isiDariYoutube', 'ZyXwVuTsRqP')
      ->assertSet('judul', 'Judul ketikan admin')->assertSet('deskripsi', 'Deskripsi ZyXwVuTsRqP')
      ->call('simpan')->assertHasNoErrors();
    $this->assertSame(['Judul ketikan admin', '2026-11-30', 'Deskripsi ZyXwVuTsRqP'], [
      ($v = ModelYoutube::where('link', 'ZyXwVuTsRqP')->sole())->judul, $v->tanggal->toDateString(), $v->deskripsi,
    ]);

    // Mengubah video yang sudah lengkap: tanpa permintaan ke YouTube.
    $lengkap = ModelYoutube::create(['link' => 'LkPmNbVcXzA', 'judul' => 'Lengkap', 'tanggal' => '2026-01-02', 'deskripsi' => 'Isi']);
    $permintaan = count(Http::recorded());
    Livewire::test(Youtube::class)->call('ubah', $lengkap->id)->call('isiDariYoutube', 'LkPmNbVcXzA')
      ->assertSet('judul', 'Lengkap')->assertSet('deskripsi', 'Isi');
    $this->assertCount($permintaan, Http::recorded());
  }

  public function test_tombol_ambil_dari_youtube_hanya_menambah_yang_belum_ada(): void
  {
    $this->masuk('admin-kendarikota');
    [$ada, $dihapus, $baru] = ['AdaSudahUj1', 'DihapusUji1', 'BaruKanalU1'];
    $entri = fn (string $v, string $terbit) => '<entry><yt:videoId>' . $v . '</yt:videoId><title>Judul ' . $v . '</title>'
      . '<link rel="alternate" href="https://www.youtube.com/watch?v=' . $v . '"/><published>' . $terbit . '</published>'
      . '<media:group><media:description>Deskripsi ' . $v . '</media:description></media:group></entry>';
    Http::fake([
      'www.youtube.com/feeds/*' => Http::sequence()
        ->push('<?xml version="1.0"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">'
          . $entri($baru, '2026-11-30T02:00:00+00:00') . $entri($dihapus, '2026-11-29T02:00:00+00:00') . $entri($ada, '2026-11-28T02:00:00+00:00') . '</feed>')
        ->whenEmpty(Http::response('galat', 500)),
    ]);
    ModelYoutube::create(['link' => $ada, 'judul' => 'Sudah ada', 'tanggal' => '2026-11-28', 'deskripsi' => 'Isi']);
    ModelYoutube::create(['link' => $dihapus, 'judul' => 'Pernah dihapus', 'tanggal' => '2026-11-29', 'deskripsi' => 'Isi'])->delete();

    Livewire::test(Youtube::class)->assertSeeHtml('wire:click="ambilDariKanal"')
      ->call('ambilDariKanal')
      ->assertDispatched('toast', pesan: '1 video baru ditambahkan dan 1 video yang pernah dihapus dikembalikan dari kanal YouTube.', jenis: 'sukses')
      // Kanal gagal dihubungi: pesan galat, data tidak berubah.
      ->call('ambilDariKanal')
      ->assertDispatched('toast', pesan: 'Kanal YouTube tidak bisa dihubungi. Coba lagi beberapa saat lagi.', jenis: 'galat');

    foreach ([$ada, $dihapus, $baru] as $link) {
      $this->assertSame(1, ModelYoutube::withTrashed()->where('link', $link)->count(), "$link ganda");
      $this->assertTrue(ModelYoutube::where('link', $link)->exists(), "$link tidak tampil");
    }
    $this->assertSame('Sudah ada', ModelYoutube::where('link', $ada)->value('judul'));
  }

  public function test_pengaturan_kontak_darurat(): void
  {
    $this->masuk('admin-kendarikota');

    Livewire::test(Pengaturan::class)
      ->set('isian.ig', 'https://instagram.com/uji')
      ->set('kontak', [['nama' => 'Damkar Kota Uji', 'nomor' => '113', 'keterangan' => '', 'ikon' => 'damkar']])
      ->call('simpan')
      ->assertHasNoErrors();

    $this->assertSame('https://instagram.com/uji', ModelPengaturan::where('slug', 'ig')->value('value'));
    $kontak = json_decode(ModelPengaturan::where('slug', 'kontak_darurat')->value('value'), true);
    $this->assertSame('Damkar Kota Uji', $kontak[0]['nama']);
    $this->assertNull($kontak[0]['keterangan']);
  }

  public function test_batas_unggah_diatur_dari_pengaturan(): void
  {
    Storage::fake('public');
    $this->masuk('admin-kendarikota');
    ModelPengaturan::whereIn('slug', [BatasUnggah::GAMBAR, BatasUnggah::BERKAS])->delete();

    // Belum pernah diatur: bawaan gambar 10 MB, berkas 200 MB.
    Livewire::test(Pengaturan::class)
      ->assertSet('batas.' . BatasUnggah::GAMBAR, 10)
      ->assertSet('batas.' . BatasUnggah::BERKAS, 200)
      ->set('batas.' . BatasUnggah::GAMBAR, BatasUnggah::PLAFON_GAMBAR_MB + 1)
      ->call('simpan')
      ->assertHasErrors('batas.' . BatasUnggah::GAMBAR)
      ->set('batas.' . BatasUnggah::GAMBAR, '1')
      ->set('batas.' . BatasUnggah::BERKAS, '2')
      ->call('simpan')
      ->assertHasNoErrors();

    $this->assertSame(1024, BatasUnggah::gambarKb());
    $this->assertSame(2048, BatasUnggah::berkasKb());

    // Batas baru langsung dipakai validasi form lain: gambar 1,5 MB ditolak, 0,5 MB diterima.
    $form = fn () => Livewire::test(PengumumanForm::class)
      ->set('judul', 'Uji Batas Unggah')
      ->set('link', 'https://contoh.test/dokumen.pdf')
      ->set('sumber', 'Diskominfo')
      ->set('tanggal', '2026-11-28T09:00');

    $form()->set('gambarBaru', UploadedFile::fake()->image('besar.jpg')->size(1536))
      ->call('simpan')
      ->assertHasErrors(['gambarBaru' => 'max'])
      ->assertSee('tidak boleh lebih dari 1 MB.');
    $form()->set('gambarBaru', UploadedFile::fake()->image('kecil.jpg')->size(512))
      ->call('simpan')
      ->assertHasNoErrors();
  }

  public function test_opd_tidak_bisa_mengubah_dokumen_opd_lain(): void
  {
    $opd = $this->masuk('admin-opd');
    $lain = User::where('role', 'admin-opd')->whereKeyNot($opd->id)->firstOrFail();
    $milikLain = DokumenPPID::create(['users_id' => $lain->id, 'kategori' => 'informasi-berkala', 'judul' => 'Milik OPD Lain', 'slug' => uniqid('uji-'), 'tanggal_publish' => now()->toDateString()]);

    Livewire::test(Dokumen::class, ['jenis' => 'berkala'])
      ->call('ubah', $milikLain->id)
      ->assertNotFound();

    Livewire::test(Dokumen::class, ['jenis' => 'berkala'])
      ->call('konfirmasiHapus', $milikLain->id)
      ->assertNotFound();
    $this->assertNotNull($milikLain->fresh());
  }

  public function test_opd_menambah_dokumen_atas_namanya_sendiri(): void
  {
    $opd = $this->masuk('admin-opd');
    $lain = User::where('role', 'admin-opd')->whereKeyNot($opd->id)->firstOrFail();

    Livewire::test(Dokumen::class, ['jenis' => 'serta-merta'])
      ->call('tambah')
      ->set('judulDokumen', 'Dokumen Serta Merta Uji')
      ->set('users_id', (string) $lain->id) // dicoba dipalsukan
      ->call('simpan')
      ->assertHasNoErrors();

    $dok = DokumenPPID::where('judul', 'Dokumen Serta Merta Uji')->firstOrFail();
    $this->assertSame($opd->id, (int) $dok->users_id);
    $this->assertSame('informasi-serta-merta', $dok->kategori);
    $this->assertSame('dokumen-serta-merta-uji', $dok->slug);
  }

  public function test_konfirmasi_permohonan(): void
  {
    $this->masuk('admin-ppid');
    $permohonan = PermohonanInformasi::where('status', 'Pending')->firstOrFail();

    Livewire::test(Permohonan::class)
      ->call('konfirmasi', $permohonan->id)
      ->set('status', 'Disetujui')
      ->set('catatan', 'Dokumen dikirim lewat email.')
      ->call('simpanKonfirmasi')
      ->assertHasNoErrors();

    $this->assertSame('Disetujui', $permohonan->fresh()->status);
    $this->assertSame('Dokumen dikirim lewat email.', $permohonan->fresh()->catatan);
  }
}
