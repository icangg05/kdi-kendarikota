<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Pages\FormKeberatan;
use App\Livewire\Pages\FormPermohonan;
use App\Livewire\Pages\Ppid;
use App\Livewire\Pages\PpidDokumen;
use App\Livewire\Pages\PpidJenisInformasi;
use App\Livewire\Pages\PpidLacak;
use App\Models\DokumenPPID;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman & form PPID. Memakai database dev (rollback); unggahan ke disk palsu. */
class PpidTest extends TestCase
{
  use DatabaseTransactions;

  private function permohonan(array $isi = []): PermohonanInformasi
  {
    return PermohonanInformasi::create($isi + [
      'nomor_registrasi'          => 'UJI-' . strtoupper(uniqid()),
      'nama_pemohon'              => 'Pemohon Uji',
      'nomor_ktp'                 => '74' . random_int(10000000000000, 99999999999999),
      'foto_ktp'                  => 'foto-ktp/rahasia.jpg',
      'alamat'                    => 'Jl. Rahasia No. 1',
      'pekerjaan'                 => 'Swasta',
      'no_hp'                     => '081200000000',
      'email'                     => 'rahasia@uji.test',
      'rincian_informasi'         => 'Rincian uji',
      'tujuan_permohonan'         => 'Tujuan uji',
      'cara_memperoleh_informasi' => 'Membaca',
      'mendapatkan_salinan'       => 'Softcopy',
      'cara_mendapatkan_salinan'  => 'Email',
      'tanggal_diajukan'          => now(),
      'status'                    => 'Pending',
    ]);
  }

  private function kodeCaptcha(string $kelas): string
  {
    return session('captcha.' . $kelas);
  }

  public function test_hub_dan_tautan_menu_lama_dialihkan(): void
  {
    $this->get('/ppid')->assertOk()->assertSee('Cari dokumen')->assertSee('Lacak status')->assertSee('Laporan layanan');
    $this->get('/ppid?menu=ipkd')->assertRedirect('/ppid/ipkd');
    $this->get('/ppid?menu=cek-permohonan')->assertRedirect('/ppid/lacak-status');
    $this->get('/ppid?menu=cek-status-pengajuan-keberatan')->assertRedirect('/ppid/lacak-status?jenis=keberatan');
    $this->get('/ppid?menu=3')->assertRedirect('/ppid/profil#bagian-3');
    $this->get('/ppid/profil')->assertOk();
    $this->get('/ppid/ipkd')->assertOk();
  }

  public function test_lacak_cukup_nik_menampilkan_semua_permohonan_dan_menyamarkan_data(): void
  {
    $nik = '74' . random_int(10000000000000, 99999999999999);
    $ditolak = $this->permohonan(['nomor_ktp' => $nik, 'status' => 'Ditolak', 'catatan' => 'Informasi dikecualikan']);
    $diproses = $this->permohonan(['nomor_ktp' => $nik, 'rincian_informasi' => 'Data jalan rusak per kecamatan']);
    $orangLain = $this->permohonan();

    // NIK harus 16 angka.
    Livewire::test(PpidLacak::class)->set('nik', '1234')->call('lacak')->assertHasErrors('nik')->assertSet('hasil', null);

    // NIK tanpa pengajuan → keadaan kosong.
    Livewire::test(PpidLacak::class)->set('nik', '0000000000000001')->call('lacak')
      ->assertSee('Belum ada pengajuan dengan NIK ini')->assertSet('hasil.permohonan', []);

    $komponen = Livewire::test(PpidLacak::class)->set('nik', $nik)->call('lacak')
      ->assertSee('2 pengajuan ditemukan')
      ->assertSee($ditolak->nomor_registrasi)->assertSee($diproses->nomor_registrasi)
      ->assertDontSee($orangLain->nomor_registrasi)
      ->assertSee('P***** U**')
      ->assertSee('Informasi dikecualikan')
      ->assertSee('Data jalan rusak per kecamatan')
      ->assertSee('Ajukan keberatan')
      ->assertDontSee('Pemohon Uji')
      ->assertDontSee('Jl. Rahasia')
      ->assertDontSee('rahasia@uji.test')
      ->assertDontSee('081200000000');

    $hasil = $komponen->get('hasil');
    $this->assertCount(2, $hasil['permohonan']);
    $this->assertSame(substr($nik, -4), $hasil['nikAkhir']);
    foreach ($hasil['permohonan'] as $item) {
      foreach (['alamat', 'email', 'no_hp', 'foto_ktp', 'pekerjaan', 'nomor_ktp', 'nama_pemohon'] as $kunci) {
        $this->assertArrayNotHasKey($kunci, $item);
      }
    }
  }

  public function test_lacak_keberatan_dengan_nik(): void
  {
    $p = $this->permohonan();
    PengajuanKeberatan::create([
      'nomor_registrasi' => $p->nomor_registrasi, 'nomor_ktp' => $p->nomor_ktp, 'status' => 'Selesai', 'catatan' => 'Sudah ditindaklanjuti',
      'tujuan_penggunaan' => 'x', 'nama_pemohon' => 'Pemohon Uji', 'alamat_pemohon' => 'Jl. Rahasia', 'pekerjaan' => 'x', 'no_hp_pemohon' => '081299999999',
      'kasus_posisi' => 'x', 'alasan' => FormKeberatan::ALASAN[0], 'tanggal_diajukan' => now(),
    ]);

    Livewire::withQueryParams(['jenis' => 'keberatan'])->test(PpidLacak::class)
      ->set('nik', $p->nomor_ktp)->call('lacak')
      ->assertSet('jenis', 'keberatan')
      ->assertSee('Sudah ditindaklanjuti')->assertSee($p->nomor_registrasi)
      ->assertDontSee('Jl. Rahasia')->assertDontSee('081299999999');

    // Dari tab permohonan, status keberatannya ikut tampil.
    Livewire::withQueryParams([])->test(PpidLacak::class)->set('nik', $p->nomor_ktp)->call('lacak')
      ->assertSee('Keberatan untuk permohonan ini sudah diajukan')->assertSet('hasil.permohonan.0.keberatan', 'Selesai');
  }

  public function test_lacak_membuka_tab_yang_berisi(): void
  {
    $p = $this->permohonan();

    Livewire::withQueryParams(['jenis' => 'keberatan'])->test(PpidLacak::class)
      ->set('nik', $p->nomor_ktp)->call('lacak')->assertSet('jenis', 'permohonan')->assertSee($p->nomor_registrasi);
  }

  public function test_lacak_dibatasi_percobaan(): void
  {
    $komponen = Livewire::test(PpidLacak::class);
    for ($i = 0; $i < PpidLacak::BATAS_PER_MENIT; $i++) {
      $komponen->set('nik', '0000000000000000')->call('lacak');
    }
    $komponen->call('lacak')->assertHasErrors('nik');
  }

  public function test_form_permohonan_validasi_captcha_dan_sukses(): void
  {
    Storage::fake('public');
    $isian = [
      'nama_pemohon' => 'Warga Uji', 'nomor_ktp' => '7471000000000001', 'alamat' => 'Kendari', 'pekerjaan' => 'PNS',
      'no_hp' => '0812', 'email' => 'warga@uji.test', 'rincian_informasi' => 'Data APBD', 'tujuan_permohonan' => 'Penelitian',
      'cara_memperoleh_informasi' => 'Membaca', 'mendapatkan_salinan' => 'Softcopy', 'cara_mendapatkan_salinan' => 'Email',
    ];

    // Validasi (pesan Bahasa Indonesia)
    Livewire::test(FormPermohonan::class)->call('kirim')
      ->assertHasErrors(['nama_pemohon' => 'required', 'foto_ktp' => 'required', 'captcha' => 'required'])
      ->assertSee('wajib diisi');

    // Captcha salah ditolak, tidak tersimpan
    $komponen = Livewire::test(FormPermohonan::class)->set($isian)->set('foto_ktp', UploadedFile::fake()->image('ktp.png'))
      ->set('captcha', 'SALAH1')->call('kirim')->assertHasErrors('captcha');
    $this->assertFalse(PermohonanInformasi::where('email', 'warga@uji.test')->exists());

    // Captcha benar (tidak peka huruf besar/kecil) → tersimpan + nomor registrasi tampil
    $komponen->set('captcha', strtolower($this->kodeCaptcha(FormPermohonan::class)))->call('kirim')->assertHasNoErrors();
    $baru = PermohonanInformasi::where('email', 'warga@uji.test')->firstOrFail();
    $this->assertMatchesRegularExpression('/^PPID-' . now()->year . '\d{3,}$/', $baru->nomor_registrasi);
    Storage::disk('public')->assertExists($baru->foto_ktp);
    // Foto KTP tetap bernama acak penuh (disk publik), bukan nama asli "ktp".
    $this->assertStringNotContainsString('ktp_', basename($baru->foto_ktp));
    $komponen->assertSet('terkirim', $baru->nomor_registrasi)->assertSee($baru->nomor_registrasi)->assertSet('nama_pemohon', '');
  }

  public function test_form_keberatan_pakai_nik_pilih_permohonan_lalu_kirim(): void
  {
    $nik = '74' . random_int(10000000000000, 99999999999999);
    $p = $this->permohonan(['nomor_ktp' => $nik, 'status' => 'Ditolak']);
    $lain = $this->permohonan(['nomor_ktp' => $nik]);
    $orangLain = $this->permohonan();

    // NIK tanpa permohonan → daftar kosong, isian tidak tampil, kirim ditolak di server.
    Livewire::test(FormKeberatan::class)->set('nik', '0000000000000002')->call('cariPermohonan')
      ->assertSet('daftar', [])->assertSee('Belum ada permohonan dengan NIK')->assertDontSee('Isi keberatan')
      ->call('kirim')->assertHasErrors('pilihan');

    // NIK → semua permohonan atas NIK itu (nama tersamar), milik orang lain tidak ikut; isian belum tampil sebelum memilih.
    $komponen = Livewire::test(FormKeberatan::class)->set('nik', $nik)->call('cariPermohonan')
      ->assertSee($p->nomor_registrasi)->assertSee($lain->nomor_registrasi)->assertDontSee($orangLain->nomor_registrasi)
      ->assertSee('P***** U**')->assertDontSee('Pemohon Uji')->assertDontSee('Jl. Rahasia')
      ->assertDontSee('Kirim keberatan');
    $this->assertCount(2, $komponen->get('daftar'));

    // Memilih nomor di luar daftar NIK ditolak.
    $komponen->set('pilihan', $orangLain->nomor_registrasi)->assertSet('nomorTerverifikasi', '')->assertDontSee('Kirim keberatan');

    // Memilih permohonan sendiri → isian tampil; alamat/HP/pekerjaan tidak diisi otomatis.
    $komponen->set('pilihan', $p->nomor_registrasi)->assertSet('nomorTerverifikasi', $p->nomor_registrasi)
      ->assertSee('Kirim keberatan')->assertSet('alamat_pemohon', '')->assertSet('no_hp_pemohon', '')->assertSet('tujuan_penggunaan', 'Tujuan uji')
      ->set('kasus_posisi', 'Permohonan ditolak tanpa alasan')->set('alasan', FormKeberatan::ALASAN[0])
      ->set('alamat_pemohon', 'Jl. Baru 2')->set('pekerjaan', 'Wiraswasta')->set('no_hp_pemohon', '081300000000');

    // Captcha salah ditolak.
    $komponen->set('captcha', 'SALAH')->call('kirim')->assertHasErrors('captcha');
    $this->assertFalse(PengajuanKeberatan::where('nomor_registrasi', $p->nomor_registrasi)->exists());

    $komponen->set('captcha', $this->kodeCaptcha(FormKeberatan::class))->call('kirim')->assertHasNoErrors()->assertSet('terkirim', true);
    $k = PengajuanKeberatan::where('nomor_registrasi', $p->nomor_registrasi)->firstOrFail();
    $this->assertSame($nik, $k->nomor_ktp);
    $this->assertSame('Pemohon Uji', $k->nama_pemohon);
    $this->assertNull($k->nama_kuasa_pemohon);

    // Keberatan yang sudah selesai tidak bisa dipilih lagi.
    $k->update(['status' => 'Selesai']);
    Livewire::test(FormKeberatan::class)->set('nik', $nik)->call('cariPermohonan')
      ->assertSee('Keberatannya sudah selesai ditindaklanjuti')
      ->set('pilihan', $p->nomor_registrasi)->assertSet('nomorTerverifikasi', '');
  }

  public function test_form_keberatan_dari_tautan_lacak_langsung_terpilih(): void
  {
    $p = $this->permohonan();

    Livewire::withQueryParams(['no_registrasi' => strtolower($p->nomor_registrasi)])->test(FormKeberatan::class)
      ->set('nik', $p->nomor_ktp)->call('cariPermohonan')
      ->assertSet('pilihan', $p->nomor_registrasi)->assertSet('nomorTerverifikasi', $p->nomor_registrasi)->assertSee('Kirim keberatan');
  }

  public function test_captcha_berupa_gambar_dari_server(): void
  {
    // Kode tidak pernah ada di HTML; yang tampil gambar dari /captcha/{jenis}.
    $html = $this->get('/ppid/form-permohonan')->assertOk()->getContent();
    $kode = session('captcha.' . FormPermohonan::class);
    $this->assertNotEmpty($kode);
    $this->assertStringNotContainsString($kode, $html);
    $this->assertStringContainsString('/captcha/permohonan?v=', $html);

    $gambar = $this->get('/captcha/permohonan')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->assertStringContainsString('no-store', $gambar->headers->get('Cache-Control'));
    $this->assertStringStartsWith("\x89PNG", $gambar->getContent());
    $this->assertSame($kode, session('captcha.' . FormPermohonan::class), 'Memuat gambar tidak mengganti kode.');

    $this->get('/captcha/tidak-ada')->assertNotFound();
  }

  public function test_pilihan_keberatan_terkunci_dari_browser(): void
  {
    $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
    Livewire::test(FormKeberatan::class)->set('nomorTerverifikasi', 'PPID-2025001');
  }

  public function test_daftar_dokumen_dan_detail(): void
  {
    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'tidak-ada'])->assertStatus(404);

    $dok = DokumenPPID::create([
      'kategori' => 'informasi-berkala', 'judul' => 'Dokumen Uji ' . uniqid(), 'slug' => 'dokumen-uji-' . uniqid(),
      'tanggal_publish' => now(), 'total_unduh' => 1234, 'total_lihat' => 5,
    ]);

    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'informasi-berkala'])
      ->set('cari', $dok->judul)->assertSee($dok->judul)->assertSee('Tanggal terbit')->assertSee('Dilihat')
      ->assertSee(now()->locale('id')->translatedFormat('j M Y'));

    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'daftar-informasi'])
      ->set('cari', $dok->judul)->assertSee($dok->judul)->assertSee('Informasi Berkala');

    // Saringan perangkat daerah memakai pilihan bersaringan.
    $opd = \App\Models\User::whereHas('dokumen_ppid')->first();
    if ($opd) {
      Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'daftar-informasi'])
        ->assertSeeHtml('x-data="pilihCari(')->set('opd', \App\Support\Samaran::kode($opd->id, \App\Models\User::class))
        ->assertViewHas('opdAktif', fn ($o) => $o['nilai'] === \App\Support\Samaran::kode($opd->id, \App\Models\User::class))
        ->assertDontSeeHtml('opd=' . $opd->id);
    }

    Livewire::test(PpidDokumen::class, ['jenisInformasi' => 'informasi-berkala', 'slug' => $dok->slug])->assertSee($dok->judul);
    $this->assertSame(6, $dok->fresh()->total_lihat);
  }

  public function test_ipkd_tabel_dan_saringan_tahun(): void
  {
    $this->get('/ppid/ipkd')->assertOk()->assertSee('Judul dokumen')->assertSee('x-data="pilihCari(', false);
    $tahun = (string) \App\Models\DokumenIPKD::min('tahun_pelaporan');
    $this->get(route('menu-ipkd', $tahun))->assertOk()->assertSee('Tabel dokumen IPKD ' . $tahun);
  }

  public function test_profil_ppid_berupa_tab(): void
  {
    $html = $this->get('/ppid/profil')->assertOk()->getContent();
    $this->assertStringContainsString('role="tablist"', $html);
    $this->assertSame(\App\Models\PPID::count(), substr_count($html, 'role="tabpanel"'));
    $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
  }

  public function test_tabel_daftar_informasi_saringan_tanggal_urutan_dan_baris(): void
  {
    $kode = 'Tabel ' . uniqid();
    $lama = DokumenPPID::create(['kategori' => 'informasi-berkala', 'judul' => "$kode Alfa", 'slug' => 'tabel-a-' . uniqid(), 'tanggal_publish' => '2021-03-10', 'total_lihat' => 9]);
    $baru = DokumenPPID::create(['kategori' => 'informasi-berkala', 'judul' => "$kode Beta", 'slug' => 'tabel-b-' . uniqid(), 'tanggal_publish' => '2024-07-01', 'total_lihat' => 1]);

    $komponen = Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'informasi-berkala'])->set('cari', $kode)
      ->assertSeeInOrder([$baru->judul, $lama->judul]);

    // Rentang tanggal terbit (tertukar dirapikan otomatis).
    $komponen->set('dari', '2024-12-31')->set('sampai', '2024-01-01')
      ->assertSet('dari', '2024-01-01')->assertSet('sampai', '2024-12-31')
      ->assertSee($baru->judul)->assertDontSee($lama->judul)->assertSeeHtml('wire:click="hapusSaringan"');
    $komponen->set('dari', 'bukan-tanggal')->assertSet('dari', '')->call('hapusSaringan')->assertSet('sampai', '')->assertSet('cari', '');

    // Urutan kolom: judul A→Z, lalu dibalik.
    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'informasi-berkala'])->set('cari', $kode)
      ->call('urutkan', 'judul')->assertSet('urut', 'judul')->assertSeeInOrder([$lama->judul, $baru->judul])
      ->call('urutkan', 'judul')->assertSet('arah', 'desc')->assertSeeInOrder([$baru->judul, $lama->judul])
      ->call('urutkan', 'tidak-ada')->assertSet('urut', 'judul');

    // Baris per halaman hanya pilihan yang tersedia.
    Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => 'daftar-informasi'])
      ->set('perHalaman', '50')->assertViewHas('dokumen', fn ($p) => $p->perPage() === 50)
      ->set('perHalaman', '9999')->assertSet('perHalaman', '25');
  }

  public function test_ipkd_ganti_tahun_di_tempat(): void
  {
    $tahun = \App\Models\DokumenIPKD::selectRaw('DISTINCT tahun_pelaporan')->orderBy('tahun_pelaporan')->pluck('tahun_pelaporan')->map(fn ($t) => (string) $t);
    if ($tahun->count() < 2) {
      $this->markTestSkipped('Butuh dua tahun pelaporan.');
    }
    Livewire::test(\App\Livewire\Pages\Ipkd::class)
      ->assertSet('tahun', $tahun->last())
      ->set('tahun', $tahun->first())->assertSet('tahun', $tahun->first())->assertSee('IPKD ' . $tahun->first())
      ->set('tahun', '1999')->assertSet('tahun', $tahun->last());
  }

  public function test_detail_dan_unduhan_berkas_yang_tidak_ada_di_server(): void
  {
    $dok = DokumenPPID::create([
      'kategori' => 'informasi-berkala', 'judul' => 'Berkas Hilang ' . uniqid(), 'slug' => 'berkas-hilang-' . uniqid(),
      'tanggal_publish' => now(), 'lampiran' => 'dokumen-ppid/tidak-ada-' . uniqid() . '.pdf',
    ]);

    Livewire::test(PpidDokumen::class, ['jenisInformasi' => 'informasi-berkala', 'slug' => $dok->slug])
      ->assertSee('belum tersedia di server')->assertSee('img/default/dokumen.svg')
      ->assertDontSee('Unduh dokumen')->assertDontSee('Pratinjau');

    // Tautan unduh langsung tidak lagi galat 500: kembali ke detail, hitungan unduhan tidak bertambah.
    $this->get(route('downloadDokumenPPID', $dok->kodeSamaran()))->assertRedirect(route('menuPPIDJenisInformasiDetail', ['informasi-berkala', $dok->slug]));
    $this->assertSame(0, (int) $dok->fresh()->total_unduh);
  }
}
