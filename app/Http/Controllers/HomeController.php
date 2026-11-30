<?php

namespace App\Http\Controllers;

use App\Models\DokumenPPID;
use Illuminate\Support\Facades\Storage;

/** Halaman publik ada di app/Livewire/Pages; controller ini tinggal untuk unduhan berkas PPID. */
class HomeController extends Controller
{
  /** Unduh lampiran dokumen PPID. `$kode` = kode samaran (App\Support\Samaran); ID angka dari tautan lama dialihkan. */
  public function downloadDokumenPPID(string $kode)
  {
    [$data, $lama] = DokumenPPID::dariTautan($kode);
    if ($lama) {
      return redirect()->route('downloadDokumenPPID', $data->kodeSamaran(), 301);
    }
    $data->load('user');

    // Berkas belum diunggah / fisiknya tidak ada: kembali ke halaman detail (yang menjelaskannya), bukan galat 500.
    if (! $data->lampiran || ! Storage::disk('public')->exists($data->lampiran)) {
      return redirect()->route('menuPPIDJenisInformasiDetail', [$data->kategori ?: 'informasi-berkala', $data->slug]);
    }
    $data->increment('total_unduh');

    if ($data->lampiran) {
      $extension = pathinfo($data->lampiran, PATHINFO_EXTENSION);

      // kalau ada user, sertakan nama user; kalau tidak, cukup judul saja
      $fileName = $data->judul;
      if ($data->user?->name) {
        $fileName .= '_' . $data->user->name;
      }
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
