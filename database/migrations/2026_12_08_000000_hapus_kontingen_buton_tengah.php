<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kab. Buton Tengah tidak mengirim kontingen ke Porprov XV Sultra 2026 (satu-satunya daerah yang absen), jadi barisnya
 * dihapus dari klasemen: peserta tinggal 16 kab/kota.
 *
 * Jalankan dengan --path (riwayat tabel migrations di server tidak lengkap):
 * php artisan migrate --path=database/migrations/2026_12_08_000000_hapus_kontingen_buton_tengah.php --force
 */
return new class extends Migration
{
  private const SLUG = 'kab-buton-tengah';

  public function up(): void
  {
    if (Schema::hasTable('porprov_kontingen')) {
      DB::table('porprov_kontingen')->where('slug', self::SLUG)->delete();
    }
  }

  public function down(): void
  {
    if (Schema::hasTable('porprov_kontingen') && ! DB::table('porprov_kontingen')->where('slug', self::SLUG)->exists()) {
      DB::table('porprov_kontingen')->insert(['nama' => 'Kab. Buton Tengah', 'slug' => self::SLUG]);
    }
  }
};
