<?php

/*
| Panel admin Livewire (pengganti panel Filament). Alamat halaman sama dengan panel lama supaya markah staf tetap
| jalan. Identitas, hak akses, dan menu tiap panel: App\Admin\Panel. Halaman: app/Livewire/Admin.
*/

use App\Admin\Panel;
use App\Http\Controllers\Admin\CadanganController;
use App\Http\Controllers\Admin\KeluarController;
use App\Livewire\Admin;
use App\Livewire\Admin\Ipkd;
use App\Livewire\Admin\Porprov;
use App\Livewire\Admin\Portal;
use App\Livewire\Admin\Ppid;
use Illuminate\Support\Facades\Route;

foreach (Panel::semua() as $panel) {
  Route::prefix($panel->awalan)->name("{$panel->kunci}.")->group(function () use ($panel) {
    Route::livewire('/login', Admin\Masuk::class)->defaults('panel', $panel->kunci)->name('login');
    Route::post('/logout', KeluarController::class)->defaults('panel', $panel->kunci)->name('logout');
  });
}

Route::prefix('admin')->name('admin.')->middleware('panel:admin')->group(function () {
  Route::livewire('/', Admin\Dasbor::class)->defaults('panel', 'admin')->name('dasbor');
  Route::livewire('/profile', Admin\Profil::class)->defaults('panel', 'admin')->name('profil');
  Route::livewire('/pengaturan', Portal\Pengaturan::class)->name('pengaturan');
  Route::livewire('/pesan', Portal\Pesan::class)->name('pesan');
  Route::livewire('/akun-admin', Portal\AkunAdmin::class)->name('akun');
  Route::livewire('/cadangan-database', Portal\Cadangan::class)->name('cadangan');
  Route::post('/cadangan-database/unduh', CadanganController::class)->name('cadangan.unduh');

  Route::livewire('/slider', Portal\Slider::class)->name('slider');
  Route::livewire('/popup', Portal\Popup::class)->name('popup');
  Route::livewire('/indikator', Portal\Indikator::class)->name('indikator');
  Route::livewire('/aplikasi', Portal\Aplikasi::class)->name('aplikasi');
  Route::livewire('/infografis', Portal\Infografis::class)->name('infografis');
  Route::livewire('/youtube', Portal\Youtube::class)->name('youtube');
  Route::livewire('/twibbon', Portal\Twibbon::class)->name('twibbon');

  Route::livewire('/halaman', Portal\Halaman::class)->name('halaman');
  Route::livewire('/halaman/{id}/edit', Portal\HalamanUbah::class)->whereNumber('id')->name('halaman.ubah');
  Route::livewire('/ruang-lingkup', Portal\RuangLingkup::class)->name('ruang-lingkup');
  Route::livewire('/pejabat', Portal\Pejabat::class)->name('pejabat');
  Route::livewire('/pejabat/create', Portal\PejabatForm::class)->name('pejabat.tambah');
  Route::livewire('/pejabat/{id}/edit', Portal\PejabatForm::class)->whereNumber('id')->name('pejabat.ubah');
  Route::livewire('/jabatan', Portal\Jabatan::class)->name('jabatan');
  Route::livewire('/opd', Portal\Opd::class)->name('opd');
  Route::livewire('/opd/{id}/edit', Portal\OpdUbah::class)->whereNumber('id')->name('opd.ubah');
  Route::livewire('/demografi', Portal\Demografi::class)->name('demografi');
  Route::livewire('/demografi/{id}/kelurahan', Portal\DemografiKelurahan::class)->whereNumber('id')->name('demografi.kelurahan');

  Route::livewire('/pengumuman', Portal\Pengumuman::class)->name('pengumuman');
  Route::livewire('/pengumuman/create', Portal\PengumumanForm::class)->name('pengumuman.tambah');
  Route::livewire('/pengumuman/{id}/edit', Portal\PengumumanForm::class)->whereNumber('id')->name('pengumuman.ubah');
  Route::livewire('/agenda', Portal\Agenda::class)->name('agenda');
  Route::livewire('/agenda/create', Portal\AgendaForm::class)->name('agenda.tambah');
  Route::livewire('/agenda/{id}/edit', Portal\AgendaForm::class)->whereNumber('id')->name('agenda.ubah');
  Route::livewire('/direktori', Portal\Direktori::class)->name('direktori');
  Route::livewire('/direktori/{id}/edit', Portal\DirektoriUbah::class)->whereNumber('id')->name('direktori.ubah');
  Route::livewire('/arsip', Portal\Arsip::class)->name('arsip');
  Route::livewire('/peraturan-daerah', Portal\Perda::class)->name('perda');
  Route::livewire('/download', Portal\Statistik::class)->name('statistik');
});

// Alamat lama panel Filament yang ejaannya berbeda.
Route::redirect('/admin/halamen', '/admin/halaman');
Route::redirect('/admin/ruang-lingkups', '/admin/ruang-lingkup');

Route::prefix('admin-ppid')->name('ppid.')->middleware('panel:ppid')->group(function () {
  Route::livewire('/', Admin\Dasbor::class)->defaults('panel', 'ppid')->name('dasbor');
  Route::livewire('/profile', Admin\Profil::class)->defaults('panel', 'ppid')->name('profil');

  Route::livewire('/tentang-ppid', Ppid\Tentang::class)->name('tentang');
  Route::livewire('/tentang-ppid/{id}/edit', Ppid\TentangUbah::class)->whereNumber('id')->name('tentang.ubah');
  Route::livewire('/informasi-berkala', Ppid\Dokumen::class)->defaults('jenis', 'berkala')->name('berkala');
  Route::livewire('/serta-merta', Ppid\Dokumen::class)->defaults('jenis', 'serta-merta')->name('serta-merta');
  Route::livewire('/setiap-saat', Ppid\Dokumen::class)->defaults('jenis', 'setiap-saat')->name('setiap-saat');
  Route::livewire('/permohonan-informasi', Ppid\Permohonan::class)->name('permohonan');
  Route::livewire('/permohonan-informasi/{id}/edit', Ppid\PermohonanUbah::class)->whereNumber('id')->name('permohonan.ubah');
  Route::livewire('/pengajuan-keberatan', Ppid\Keberatan::class)->name('keberatan');
  Route::livewire('/pengajuan-keberatan/{id}/edit', Ppid\KeberatanUbah::class)->whereNumber('id')->name('keberatan.ubah');
  Route::livewire('/opd', Ppid\AkunOpd::class)->name('opd');
});

Route::prefix('admin-ipkd')->name('ipkd.')->middleware('panel:ipkd')->group(function () {
  Route::livewire('/', Admin\Dasbor::class)->defaults('panel', 'ipkd')->name('dasbor');
  Route::livewire('/profile', Admin\Profil::class)->defaults('panel', 'ipkd')->name('profil');
  Route::livewire('/dokumen-ipkd', Ipkd\Dokumen::class)->name('dokumen');
  Route::livewire('/laporan-keuangan', Ipkd\LaporanKeuangan::class)->name('laporan-keuangan');
});

Route::prefix('admin-porprov')->name('porprov.')->middleware('panel:porprov')->group(function () {
  Route::livewire('/', Admin\Dasbor::class)->defaults('panel', 'porprov')->name('dasbor');
  Route::livewire('/profile', Admin\Profil::class)->defaults('panel', 'porprov')->name('profil');
  Route::livewire('/perolehan-medali', Porprov\Medali::class)->name('medali');
  Route::livewire('/medali-kendari', Porprov\MedaliCabor::class)->name('medali-kendari');
  Route::livewire('/jadwal-hasil', Porprov\Jadwal::class)->name('jadwal');
});
