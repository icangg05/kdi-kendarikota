<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perolehan medali Kota Kendari per cabang olahraga (Porprov XV Sultra 2026). Sejak tabel ini ada, emas/perak/perunggu
 * Kota Kendari di porprov_kontingen adalah jumlah tabel ini (App\Support\Porprov::sinkronkanKendari), tidak diisi
 * langsung lagi. Kab/kota lain tetap diisi langsung.
 *
 * 46 cabor sesuai urutan lembar "Perolehan Medali Kota Kendari" (rekap sementara, 7 Des 2026), berikut angkanya.
 *
 * Jalankan dengan --path (riwayat tabel migrations di server tidak lengkap):
 * php artisan migrate --path=database/migrations/2026_12_07_000000_create_porprov_medali_cabor_table.php --force
 */
return new class extends Migration
{
  /** [cabor, emas, perak, perunggu], urutan = nomor di rekap. */
  private array $cabor = [
    ['Menembak', 0, 0, 0],
    ['E-Sport', 0, 0, 0],
    ['Softball', 0, 0, 0],
    ['Dayung', 3, 4, 0],
    ['Akuatik', 0, 0, 0],
    ['Selam', 0, 0, 0],
    ['Karate', 1, 1, 0],
    ['Pencak Silat', 0, 0, 0],
    ['Gulat', 4, 0, 5],
    ['Sambo', 0, 0, 0],
    ['Futsal', 0, 0, 0],
    ['Kempo', 0, 0, 0],
    ['Bola Tangan', 0, 0, 0],
    ['Taekwondo', 0, 0, 0],
    ['Muay Thai', 0, 0, 0],
    ['Angkat Besi', 0, 0, 0],
    ['Kick Boxing', 0, 0, 0],
    ['Tinju', 0, 0, 4],
    ['Tarung Derajat', 0, 0, 0],
    ['Wushu', 2, 2, 0],
    ['Hapkido', 0, 0, 0],
    ['Binaraga', 0, 0, 0],
    ['Balap Motor', 0, 0, 0],
    ['Panahan', 0, 0, 0],
    ['Balap Sepeda', 0, 0, 0],
    ['Tenis Lapangan', 0, 0, 0],
    ['Sepak Takraw', 0, 0, 0],
    ['IBCA-MMA', 2, 2, 2],
    ['Billiard', 0, 0, 0],
    ['Bola Basket', 0, 0, 0],
    ['Bulu Tangkis', 0, 0, 0],
    ['Berkuda', 0, 0, 0],
    ['Bridge', 0, 0, 0],
    ['Tenis Meja', 0, 0, 0],
    ['Bola Voli', 0, 0, 0],
    ['Atletik', 0, 0, 0],
    ['Petanque', 0, 0, 0],
    ['Gateball', 0, 0, 0],
    ['Sepatu Roda', 0, 0, 0],
    ['Catur', 0, 0, 0],
    ['Sepak Bola', 0, 0, 0],
    ['Golf', 0, 0, 1],
    ['Angkat Berat', 3, 1, 0],
    ['Panjat Tebing', 0, 0, 0],
    ['Mini Football', 0, 0, 0],
    ['Pentatlon (eksebisi)', 0, 0, 0],
  ];

  public function up(): void
  {
    if (Schema::hasTable('porprov_medali_cabor')) {
      return;
    }

    Schema::create('porprov_medali_cabor', function (Blueprint $table) {
      $table->id();
      $table->unsignedSmallInteger('urutan');
      $table->string('cabor', 100)->unique();
      $table->unsignedSmallInteger('emas')->default(0);
      $table->unsignedSmallInteger('perak')->default(0);
      $table->unsignedSmallInteger('perunggu')->default(0);
      $table->dateTime('updated_at')->nullable();
    });

    $sekarang = now();
    DB::table('porprov_medali_cabor')->insert(array_map(fn (array $c, int $i) => [
      'urutan' => $i + 1,
      'cabor' => $c[0],
      'emas' => $c[1],
      'perak' => $c[2],
      'perunggu' => $c[3],
      'updated_at' => $sekarang,
    ], $this->cabor, array_keys($this->cabor)));

    // Total Kota Kendari di klasemen langsung mengikuti jumlah per cabor.
    DB::table('porprov_kontingen')->where('slug', 'kota-kendari')->update([
      'emas' => array_sum(array_column($this->cabor, 1)),
      'perak' => array_sum(array_column($this->cabor, 2)),
      'perunggu' => array_sum(array_column($this->cabor, 3)),
      'updated_at' => $sekarang,
    ]);
  }

  public function down(): void
  {
    Schema::dropIfExists('porprov_medali_cabor');
  }
};
