<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deskripsi pengumuman (HTML dari editor teks admin, opsional). Tabel agenda dan pengumuman diubah ke utf8mb4: tabel
 * lama ber-charset latin1 sehingga teks dari editor yang memuat emoji, panah, atau centang gagal disimpan. Data lama
 * seluruhnya ASCII, jadi konversinya tidak mengubah isi.
 */
return new class extends Migration
{
  public function up(): void
  {
    if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
      $charset = config('database.connections.' . DB::getDefaultConnection() . '.charset', 'utf8mb4');
      $collation = config('database.connections.' . DB::getDefaultConnection() . '.collation', 'utf8mb4_unicode_ci');

      foreach (['agenda', 'pengumuman'] as $tabel) {
        DB::statement("ALTER TABLE `{$tabel}` CONVERT TO CHARACTER SET {$charset} COLLATE {$collation}");
      }
    }

    if (! Schema::hasColumn('pengumuman', 'deskripsi')) {
      Schema::table('pengumuman', function (Blueprint $table) {
        $table->mediumText('deskripsi')->nullable()->after('judul');
      });
    }
  }

  public function down(): void
  {
    // Charset utf8mb4 dibiarkan: kembali ke latin1 bisa merusak teks yang sudah memuat karakter di luar latin1.
    if (Schema::hasColumn('pengumuman', 'deskripsi')) {
      Schema::table('pengumuman', fn (Blueprint $table) => $table->dropColumn('deskripsi'));
    }
  }
};
