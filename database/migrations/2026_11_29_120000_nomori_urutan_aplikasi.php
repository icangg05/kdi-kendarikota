<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aplikasi kini tampil menurut `urutan` 1..N (12 teratas di Akses Cepat beranda), menggantikan centang
 * `tampil_beranda`. Nomori ulang supaya isi beranda tidak berubah: yang dulu dicentang lebih dulu (urutan, nama, seperti
 * query beranda lama), lalu sisanya (urutan, id; bila tidak ada yang dicentang beranda lama memakai urutan id).
 * Kolom `tampil_beranda` dibiarkan, tidak dipakai lagi.
 */
return new class extends Migration
{
  public function up(): void
  {
    $semua = DB::table('aplikasi')->get(['id', 'nama', 'urutan', 'tampil_beranda']);
    $dicentang = $semua->filter(fn ($a) => (bool) $a->tampil_beranda)->sortBy([['urutan', 'asc'], ['nama', 'asc']]);
    $lainnya = $semua->reject(fn ($a) => (bool) $a->tampil_beranda)->sortBy([['urutan', 'asc'], ['id', 'asc']]);

    DB::transaction(function () use ($dicentang, $lainnya) {
      foreach ($dicentang->concat($lainnya)->values() as $i => $a) {
        DB::table('aplikasi')->where('id', $a->id)->update(['urutan' => $i + 1]);
      }
    });
  }

  public function down(): void
  {
    // Urutan lama (kebanyakan 0) tidak perlu dikembalikan.
  }
};
