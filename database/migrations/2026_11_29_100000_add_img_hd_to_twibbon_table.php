<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Twibbon disimpan dua versi: `img` terkompres (WebP) untuk tampilan kartu/daftar, `img_hd` berkas asli tanpa kompres
 * (nama berakhiran _HD_...) untuk generator. Baris lama tetap null: berkas `img`-nya memang PNG asli, dan generator
 * memakai `img` bila `img_hd` kosong.
 *
 * Jalankan dengan --path (riwayat tabel migrations di server tidak lengkap):
 * php artisan migrate --path=database/migrations/2026_11_29_100000_add_img_hd_to_twibbon_table.php --force
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('twibbon', function (Blueprint $table) {
      if (! Schema::hasColumn('twibbon', 'img_hd')) {
        $table->string('img_hd')->nullable()->after('img');
      }
    });
  }

  public function down(): void
  {
    Schema::table('twibbon', function (Blueprint $table) {
      if (Schema::hasColumn('twibbon', 'img_hd')) {
        $table->dropColumn('img_hd');
      }
    });
  }
};
