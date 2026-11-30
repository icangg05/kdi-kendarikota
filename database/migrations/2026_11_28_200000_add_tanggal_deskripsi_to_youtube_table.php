<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video YouTube: tanggal unggah dan deskripsi untuk kartu video (beranda & halaman Video Kegiatan). Diisi otomatis dari
 * YouTube saat video disimpan (App\Support\InfoYoutube); video lama dilengkapi dengan `php artisan youtube:lengkapi`.
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      if (! Schema::hasColumn('youtube', 'tanggal')) {
        $table->date('tanggal')->nullable()->after('judul');
      }
      if (! Schema::hasColumn('youtube', 'deskripsi')) {
        $table->text('deskripsi')->nullable()->after('tanggal');
      }
    });
  }

  public function down(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      foreach (['tanggal', 'deskripsi'] as $kolom) {
        if (Schema::hasColumn('youtube', $kolom)) {
          $table->dropColumn($kolom);
        }
      }
    });
  }
};
