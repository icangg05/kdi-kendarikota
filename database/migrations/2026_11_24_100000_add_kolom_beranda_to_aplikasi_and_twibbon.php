<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kurasi konten beranda dari panel admin:
 * - aplikasi: pilih yang tampil di Akses Cepat beranda, urutannya, dan keterangan singkat.
 * - twibbon: saklar "tampil di beranda", supaya twibbon hari besar yang sudah lewat bisa diturunkan.
 *   Baris lama diberi nilai 0 (tidak tampil) karena semuanya dari tahun-tahun sebelumnya.
 *
 * Jalankan dengan --path (riwayat tabel migrations di server tidak lengkap):
 * php artisan migrate --path=database/migrations/2026_11_24_100000_add_kolom_beranda_to_aplikasi_and_twibbon.php --force
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('aplikasi', function (Blueprint $table) {
      if (! Schema::hasColumn('aplikasi', 'keterangan')) {
        $table->string('keterangan', 120)->nullable()->after('nama');
      }
      if (! Schema::hasColumn('aplikasi', 'tampil_beranda')) {
        $table->boolean('tampil_beranda')->default(false)->after('link');
      }
      if (! Schema::hasColumn('aplikasi', 'urutan')) {
        $table->unsignedSmallInteger('urutan')->default(0)->after('tampil_beranda');
      }
    });

    Schema::table('twibbon', function (Blueprint $table) {
      if (! Schema::hasColumn('twibbon', 'tampil_beranda')) {
        $table->boolean('tampil_beranda')->default(false)->after('img');
      }
    });
  }

  public function down(): void
  {
    Schema::table('aplikasi', function (Blueprint $table) {
      $table->dropColumn(['keterangan', 'tampil_beranda', 'urutan']);
    });

    Schema::table('twibbon', function (Blueprint $table) {
      $table->dropColumn('tampil_beranda');
    });
  }
};
