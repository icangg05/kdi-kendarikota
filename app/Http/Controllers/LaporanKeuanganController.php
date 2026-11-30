<?php

namespace App\Http\Controllers;

use App\Models\LaporanKeuangan;
use Illuminate\Support\Facades\Storage;

/** Unduhan berkas Laporan Keuangan (halaman daftar & detail ada di app/Livewire/Pages). */
class LaporanKeuanganController extends Controller
{
  /**
   * Unduh berkas laporan keuangan: unggahan sendiri atau lampiran dokumen IPKD yang ditautkan. `$kode` = kode samaran.
   * Berkas belum ada / fisiknya hilang: kembali ke halaman detail (yang menjelaskannya), bukan galat 500.
   */
  public function unduh(string $kode)
  {
    $laporan = LaporanKeuangan::dariKodeSamaranAtau404($kode)->load('ipkd');

    if (! $laporan->berkasAda()) {
      return redirect()->route('laporan-keuangan.dokumen', $laporan->kodeSamaran());
    }

    // Lewat query dasar: hitungan unduh tidak mengubah updated_at.
    LaporanKeuangan::whereKey($laporan->getKey())->toBase()->increment('total_unduh');

    $berkas = $laporan->berkas();
    if (str_starts_with($berkas, 'http')) {
      return redirect()->away($berkas);
    }

    $nama = trim(preg_replace('/[\/\\\:\*\?\"\<\>\|]+/', ' ', $laporan->judul . ' TA ' . $laporan->tahun_anggaran));

    return response()->download(Storage::disk('public')->path($berkas), $nama . '.' . pathinfo($berkas, PATHINFO_EXTENSION));
  }
}
