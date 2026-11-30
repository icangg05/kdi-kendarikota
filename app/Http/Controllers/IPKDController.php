<?php

namespace App\Http\Controllers;

use App\Models\DokumenIPKD;
use Illuminate\Support\Facades\Storage;

/** Unduhan dokumen IPKD (halaman daftar & detail ada di app/Livewire/Pages). */
class IPKDController extends Controller
{
  /** Unduh lampiran dokumen IPKD. `$kode` = kode samaran (App\Support\Samaran); ID angka dari tautan lama dialihkan. */
  public function download(string $kode)
  {
    [$data, $lama] = DokumenIPKD::dariTautan($kode);
    if ($lama) {
      return redirect()->route('download-ipkd', $data->kodeSamaran(), 301);
    }

    // Berkas belum diunggah / fisiknya tidak ada: kembali ke halaman detail (yang menjelaskannya), bukan galat 500.
    if (! $data->lampiran || ! Storage::disk('public')->exists($data->lampiran)) {
      return redirect()->route('ipkd-detail', $data->kodeSamaran());
    }

    if ($data->lampiran) {
      $extension = pathinfo($data->lampiran, PATHINFO_EXTENSION);

      $fileName = $data->judul . ' - Pelaporan ' . $data->tahun_pelaporan;
      $fileName = preg_replace('/[\/\\\:\*\?\"\<\>\|]+/', ' ', $fileName);

      $fileName = trim($fileName);
      $fileName .= '.' . $extension;

      $filePath = Storage::disk('public')->path($data->lampiran);

      return response()->download(
        $filePath,
        $fileName
      );
    }

    abort(404, 'Dokumen tidak ditemukan');
  }
}
