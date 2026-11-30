<?php

namespace App\Http\Controllers;

use App\Models\Direktori;
use App\Models\DokumenIPKD;
use App\Models\DokumenPPID;
use App\Models\LaporanKeuangan;
use App\Models\Lokasi;
use App\Models\PPID;
use Illuminate\Support\Facades\Storage;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
  /** Halaman publik tetap: [alamat, frekuensi, prioritas]. */
  private const HALAMAN = [
    ['/', Url::CHANGE_FREQUENCY_DAILY, 1.0],
    ['/porprov2026', Url::CHANGE_FREQUENCY_DAILY, 0.9],
    ['/profil/sejarah-kota-kendari', Url::CHANGE_FREQUENCY_MONTHLY, 0.8],
    ['/profil/visi-misi', Url::CHANGE_FREQUENCY_MONTHLY, 0.8],
    ['/profil/walikota', Url::CHANGE_FREQUENCY_MONTHLY, 0.8],
    ['/profil/wakil-walikota', Url::CHANGE_FREQUENCY_MONTHLY, 0.8],
    ['/profil/pejabat-pemerintah', Url::CHANGE_FREQUENCY_MONTHLY, 0.7],
    ['/profil/perangkat-daerah', Url::CHANGE_FREQUENCY_MONTHLY, 0.7],
    ['/profil/ruang-lingkup', Url::CHANGE_FREQUENCY_MONTHLY, 0.7],
    ['/profil/demografi', Url::CHANGE_FREQUENCY_MONTHLY, 0.7],
    ['/event/agenda', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/event/pengumuman', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/event/video', Url::CHANGE_FREQUENCY_WEEKLY, 0.6],
    ['/arsip', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/peraturan-daerah', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/statistik', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/aplikasi', Url::CHANGE_FREQUENCY_MONTHLY, 0.6],
    ['/all-twibbon', Url::CHANGE_FREQUENCY_MONTHLY, 0.5],
    ['/laporan-keuangan', Url::CHANGE_FREQUENCY_MONTHLY, 0.8],
    ['/ppid', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/ppid/profil', Url::CHANGE_FREQUENCY_MONTHLY, 0.6],
    ['/ppid/daftar-informasi', Url::CHANGE_FREQUENCY_WEEKLY, 0.7],
    ['/ppid/informasi-berkala', Url::CHANGE_FREQUENCY_WEEKLY, 0.6],
    ['/ppid/informasi-serta-merta', Url::CHANGE_FREQUENCY_WEEKLY, 0.6],
    ['/ppid/informasi-setiap-saat', Url::CHANGE_FREQUENCY_WEEKLY, 0.6],
    ['/ppid/form-permohonan', Url::CHANGE_FREQUENCY_YEARLY, 0.5],
    ['/ppid/form-pengajuan', Url::CHANGE_FREQUENCY_YEARLY, 0.5],
    ['/ppid/lacak-status', Url::CHANGE_FREQUENCY_YEARLY, 0.4],
  ];

  /**
   * /sitemap.xml untuk mesin pencari, disusun langsung dari database setiap diminta: halaman tetap di atas ditambah
   * halaman isi (direktori & lokasi, dokumen PPID, IPKD, laporan keuangan). Alamatnya sama dengan alamat kanonik
   * masing-masing halaman. Dulu berupa berkas public/sitemap.xml yang baru diperbarui saat /sitemap dibuka.
   */
  public function index()
  {
    $sitemap = Sitemap::create();

    foreach (self::HALAMAN as [$alamat, $frekuensi, $prioritas]) {
      $sitemap->add(Url::create($alamat)->setChangeFrequency($frekuensi)->setPriority($prioritas));
    }

    foreach (Direktori::pluck('slug') as $slug) {
      $sitemap->add(Url::create("/direktori/$slug")->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)->setPriority(0.6));
    }
    foreach (Lokasi::with('direktori:id,slug')->get(['id', 'direktori_id']) as $lokasi) {
      if ($lokasi->direktori) {
        $sitemap->add(Url::create("/direktori/{$lokasi->direktori->slug}/{$lokasi->kodeSamaran()}")->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)->setPriority(0.5));
      }
    }

    foreach (DokumenPPID::get(['id', 'slug', 'kategori']) as $dokumen) {
      $sitemap->add(Url::create(route('menuPPIDJenisInformasiDetail', [$dokumen->kategori ?: 'informasi-berkala', $dokumen->slug]))->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.5));
    }

    // IPKD: alamat bertahun /ppid/ipkd/pelaporan/{tahun} (kanonik halaman IPKD), lalu tiap dokumennya.
    foreach (DokumenIPKD::whereNotNull('tahun_pelaporan')->distinct()->orderByDesc('tahun_pelaporan')->pluck('tahun_pelaporan') as $tahun) {
      $sitemap->add(Url::create(route('menu-ipkd', $tahun))->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)->setPriority(0.6));
    }
    foreach (DokumenIPKD::get(['id']) as $dokumen) {
      $sitemap->add(Url::create(route('ipkd-detail', $dokumen->kodeSamaran()))->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.5));
    }

    // Laporan keuangan: tahun bawaan sudah tercantum sebagai /laporan-keuangan di atas.
    $tahunBawaan = LaporanKeuangan::tahunBawaan();
    foreach (LaporanKeuangan::distinct()->orderByDesc('tahun_anggaran')->pluck('tahun_anggaran') as $tahun) {
      if ((string) $tahun !== $tahunBawaan) {
        $sitemap->add(Url::create(LaporanKeuangan::urlTahun((string) $tahun, $tahunBawaan))->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.6));
      }
    }
    foreach (LaporanKeuangan::get(['id', 'updated_at']) as $laporan) {
      $url = Url::create(route('laporan-keuangan.dokumen', $laporan->kodeSamaran()))->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.6);
      if ($laporan->updated_at) {
        $url->setLastModificationDate($laporan->updated_at);
      }
      $sitemap->add($url);
    }

    return response($sitemap->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
  }

  public function clearUnusedFile()
  {
    // 1. Ambil semua file gambar di folder richeditor/
    $files = Storage::files('richeditor');

    // 2. Ambil semua isi konten dari berbagai tabel/kolom
    $ppidKonten = PPID::pluck('konten')->toArray();

    // 3. Gabungkan seluruh isi konten jadi satu string besar
    $allContent = implode(' ', array_merge($ppidKonten));
    dd($allContent);

    $deleted = 0;
    foreach ($files as $file) {
      $filename = basename($file); // misalnya: gambar.jpg

      // Cek apakah nama file dipakai dalam konten HTML
      if (!str_contains($allContent, $filename)) {
        Storage::delete($file);
        $deleted++;
      }
    }

    $message = "Cleanup complete. Deleted $deleted unused images.";

    dd($message);
  }
}
