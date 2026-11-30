<?php

use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IPKDController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\CuacaController;
use App\Http\Controllers\SitemapController;
use App\Livewire\Pages;
use App\Support\Captcha;
use App\Support\PenandaImpor;
use Illuminate\Support\Facades\Route;


// Sitemap mesin pencari, disusun dari database setiap diminta (dulu berkas public/sitemap.xml yang dibuat lewat /sitemap).
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::permanentRedirect('/sitemap', '/sitemap.xml');
// Cuaca Kota Kendari (BMKG) untuk kartu "Waktu & cuaca" di hero beranda.
Route::get('/cuaca-kendari', CuacaController::class)->name('cuaca');
Route::get('/clear-unused-file', [SitemapController::class, 'clearUnusedFile'])->name('clear-unused-file');
// Gambar captcha form PPID (kode hanya di session; lihat App\Support\Captcha).
Route::get('/captcha/{jenis}', CaptchaController::class)->whereIn('jenis', array_keys(Captcha::JENIS))->middleware('throttle:60,1')->name('captcha');

// Unduhan berkas (didaftarkan sebelum rute PPID generik /ppid/{jenisInformasi}/{slug}).
// {kode}: kode samaran 6 karakter (App\Support\Samaran), bukan ID database; ID angka dari tautan lama dialihkan ke kodenya.
Route::get('/ppid/download-dokumen/{kode}', [HomeController::class, 'downloadDokumenPPID'])->whereAlphaNumeric('kode')->name('downloadDokumenPPID');
Route::get('/ppid/ipkd/download/{kode}', [IPKDController::class, 'download'])->whereAlphaNumeric('kode')->name('download-ipkd');
Route::get('/laporan-keuangan/unduh/{kode}', [LaporanKeuanganController::class, 'unduh'])->whereAlphaNumeric('kode')->name('laporan-keuangan.unduh');

// Setelah impor database di panel admin (mode lokal) dan sebelum migrasi: halaman mandiri tanpa kueri. Tanpa penanda
// impor (migrasi sudah dijalankan) dialihkan ke panel admin Cadangan database. Lihat App\Support\PenandaImpor.
Route::get('/impor-berhasil', function () {
  if (! PenandaImpor::ada()) {
    return redirect()->route('admin.cadangan');
  }

  return response()->view('impor-berhasil', ['info' => PenandaImpor::baca()])->header('Cache-Control', 'no-store');
})->name('impor-berhasil');

// Halaman publik (Livewire).
Route::livewire('/', Pages\Beranda::class)->name('home');
Route::livewire('/porprov2026', Pages\Porprov::class)->name('porprov.index');

// Profil
Route::livewire('/profil/sejarah-kota-kendari', Pages\HalamanProfil::class)->defaults('jenis', 'sejarah');
Route::livewire('/profil/visi-misi', Pages\HalamanProfil::class)->defaults('jenis', 'visi-misi');
Route::livewire('/profil/ruang-lingkup', Pages\HalamanProfil::class)->defaults('jenis', 'ruang-lingkup');
Route::livewire('/profil/walikota', Pages\ProfilPimpinan::class)->defaults('jabatan', 1);
Route::livewire('/profil/wakil-walikota', Pages\ProfilPimpinan::class)->defaults('jabatan', 2);
Route::livewire('/profil/pejabat-pemerintah', Pages\Pejabat::class);
Route::livewire('/profil/perangkat-daerah', Pages\PerangkatDaerah::class);
Route::livewire('/profil/demografi', Pages\Demografi::class)->name('demografi');
// Alamat lama /kendari-kita/* (sudah terindeks & tersebar) diarahkan permanen ke /profil/*.
Route::get('/kendari-kita/{halaman}', fn (string $halaman) => redirect("/profil/{$halaman}", 301));

// Event & dokumen
Route::livewire('/event/agenda', Pages\Agenda::class);
Route::livewire('/event/pengumuman', Pages\Pengumuman::class);
Route::livewire('/event/video', Pages\Video::class)->name('video');
Route::livewire('/arsip', Pages\TabelInformasi::class)->defaults('jenis', 'arsip');
Route::livewire('/peraturan-daerah', Pages\TabelInformasi::class)->defaults('jenis', 'peraturan-daerah');
Route::livewire('/statistik', Pages\TabelInformasi::class)->defaults('jenis', 'statistik');

// Direktori, aplikasi, twibbon
Route::livewire('/direktori/{direktori}', Pages\Direktori::class);
Route::livewire('/direktori/{direktori}/{lokasi}', Pages\DetailLokasi::class)->whereAlphaNumeric('lokasi');
Route::livewire('/aplikasi', Pages\SemuaAplikasi::class)->name('aplikasi');
Route::permanentRedirect('/all-sub-domain', '/aplikasi');
Route::livewire('/all-twibbon', Pages\DaftarTwibbon::class);
// Halaman detail twibbon dihapus: generatornya kini di /all-twibbon (?twibbon=KODE membuka bingkai itu langsung).
Route::get('/twibbon/{id}', fn (string $id) => redirect('/all-twibbon' . (($kode = \App\Models\Twibbon::find((int) $id)?->kodeSamaran()) ? '?twibbon=' . $kode : ''), 301))->whereNumber('id');

// Laporan Keuangan (menu navbar & footer; data dari /admin-ipkd/laporan-keuangan): tabel per tahun anggaran, tanpa
// {tahun} = tahun LKPD terbaru. Detail sebelum rute bertahun (tahunnya angka, jadi tidak bentrok).
Route::livewire('/laporan-keuangan/dokumen/{kode}', Pages\LaporanKeuanganDetail::class)->whereAlphaNumeric('kode')->name('laporan-keuangan.dokumen');
Route::livewire('/laporan-keuangan/{tahun?}', Pages\LaporanKeuangan::class)->whereNumber('tahun')->name('laporan-keuangan');

// PPID (rute spesifik sebelum /ppid/{jenisInformasi})
Route::livewire('/ppid', Pages\Ppid::class)->name('ppid');
Route::livewire('/ppid/form-permohonan', Pages\FormPermohonan::class)->name('menuPPIDFormPermohonan');
Route::livewire('/ppid/form-pengajuan', Pages\FormKeberatan::class)->name('form-keberatan');
Route::livewire('/ppid/profil', Pages\PpidProfil::class)->name('ppid-profil');
Route::livewire('/ppid/lacak-status', Pages\PpidLacak::class)->name('ppid-lacak');
Route::livewire('/ppid/ipkd', Pages\Ipkd::class)->name('ppid-ipkd');
Route::livewire('/ppid/ipkd/pelaporan/{tahun}', Pages\Ipkd::class)->whereNumber('tahun')->name('menu-ipkd');
Route::livewire('/ppid/ipkd/show/{kode}', Pages\IpkdDetail::class)->whereAlphaNumeric('kode')->name('ipkd-detail');
// /ppid/daftar-informasi = semua kategori; /ppid/informasi-berkala dst. = satu kategori.
Route::livewire('/ppid/{jenisInformasi}', Pages\PpidJenisInformasi::class)->name('menuPPIDJenisInformasi');
Route::livewire('/ppid/{jenisInformasi}/{slug}', Pages\PpidDokumen::class)->name('menuPPIDJenisInformasiDetail');
