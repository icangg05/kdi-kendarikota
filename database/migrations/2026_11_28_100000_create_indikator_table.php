<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Kota Kendari dalam Angka" di beranda: indikator makro (IPM, pertumbuhan ekonomi, dst.) yang dikelola di
 * /admin/indikator. Nilai disimpan sebagai teks persis seperti tampilannya ("86,36", "0,350").
 *
 * Data awal: angka BPS terbaru per 28 Nov 2026 (dikutip dari rilis/berita yang merujuk BPS Kota Kendari dan
 * BPS Provinsi Sulawesi Tenggara); admin memperbaruinya saat BPS merilis angka baru.
 */
return new class extends Migration
{
  public function up(): void
  {
    // Tabel sudah ada tanpa catatan di `migrations` (riwayat di server tidak lengkap): lewati, data awalnya juga.
    if (Schema::hasTable('indikator')) {
      return;
    }

    Schema::create('indikator', function (Blueprint $table) {
      $table->id();
      $table->string('label', 60);
      $table->string('nilai', 20);
      $table->string('satuan', 20)->nullable();
      $table->string('periode', 40);
      $table->string('sumber', 80);
      $table->unsignedSmallInteger('urutan')->default(0);
      $table->timestamps();
    });

    $sekarang = now();
    $data = [
      ['Indeks Pembangunan Manusia', '86,36', null, '2025', 'BPS Kota Kendari'],
      ['Pertumbuhan Ekonomi', '5,16', '%', '2025', 'BPS Kota Kendari'],
      ['Inflasi Tahunan', '4,47', '%', 'Oktober 2026', 'BPS Kota Kendari'],
      ['Gini Rasio', '0,350', null, '2025', 'BPS Provinsi Sulawesi Tenggara'],
      ['Penduduk Miskin', '4,18', '%', '2025', 'BPS Kota Kendari'],
      ['Tingkat Pengangguran Terbuka', '5,94', '%', '2025', 'BPS Kota Kendari'],
    ];

    DB::table('indikator')->insert(array_map(fn (array $baris, int $i) => [
      'label' => $baris[0],
      'nilai' => $baris[1],
      'satuan' => $baris[2],
      'periode' => $baris[3],
      'sumber' => $baris[4],
      'urutan' => $i + 1,
      'created_at' => $sekarang,
      'updated_at' => $sekarang,
    ], $data, array_keys($data)));
  }

  public function down(): void
  {
    Schema::dropIfExists('indikator');
  }
};
