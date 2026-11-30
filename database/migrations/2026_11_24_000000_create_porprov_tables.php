<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Porprov XV Sulawesi Tenggara 2026: perolehan medali 17 kab/kota (beranda)
 * dan jadwal & hasil pertandingan kontingen Kota Kendari (/porprov2026).
 *
 * Jalankan dengan --path (riwayat tabel migrations di server tidak lengkap):
 * php artisan migrate --path=database/migrations/2026_11_24_000000_create_porprov_tables.php --force
 */
return new class extends Migration
{
  private array $kontingen = [
    'Kota Kendari',
    'Kota Baubau',
    'Kab. Bombana',
    'Kab. Buton',
    'Kab. Buton Selatan',
    'Kab. Buton Tengah',
    'Kab. Buton Utara',
    'Kab. Kolaka',
    'Kab. Kolaka Timur',
    'Kab. Kolaka Utara',
    'Kab. Konawe',
    'Kab. Konawe Kepulauan',
    'Kab. Konawe Selatan',
    'Kab. Konawe Utara',
    'Kab. Muna',
    'Kab. Muna Barat',
    'Kab. Wakatobi',
  ];

  private array $pengaturan = [
    ['label' => 'Porprov: Tampil di Beranda', 'slug' => 'porprov_tampil_beranda', 'value' => '1'],
    ['label' => 'Porprov: Status Klasemen', 'slug' => 'porprov_status', 'value' => 'sementara'],
  ];

  public function up(): void
  {
    if (! Schema::hasTable('porprov_kontingen')) {
      Schema::create('porprov_kontingen', function (Blueprint $table) {
        $table->id();
        $table->string('nama', 100);
        $table->string('slug', 100)->unique();
        $table->unsignedSmallInteger('emas')->default(0);
        $table->unsignedSmallInteger('perak')->default(0);
        $table->unsignedSmallInteger('perunggu')->default(0);
        $table->dateTime('updated_at')->nullable();
      });

      DB::table('porprov_kontingen')->insert(array_map(fn (string $nama) => [
        'nama' => $nama,
        'slug' => Str::slug($nama),
      ], $this->kontingen));
    }

    if (! Schema::hasTable('porprov_jadwal')) {
      Schema::create('porprov_jadwal', function (Blueprint $table) {
        $table->id();
        $table->date('tanggal')->index();
        $table->time('waktu')->nullable();
        $table->string('cabor', 100)->index();
        $table->string('nomor', 150)->nullable();
        $table->string('atlet');
        $table->string('lawan', 150)->nullable();
        $table->string('venue', 150)->nullable();
        $table->string('hasil')->nullable();
        $table->string('medali', 10)->nullable();
      });
    }

    // Kolom slug di tabel pengaturan tidak unik, jadi cek dulu sebelum insert.
    foreach ($this->pengaturan as $baris) {
      if (! DB::table('pengaturan')->where('slug', $baris['slug'])->exists()) {
        DB::table('pengaturan')->insert($baris);
      }
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('porprov_jadwal');
    Schema::dropIfExists('porprov_kontingen');

    DB::table('pengaturan')
      ->whereIn('slug', array_column($this->pengaturan, 'slug'))
      ->delete();
  }
};
