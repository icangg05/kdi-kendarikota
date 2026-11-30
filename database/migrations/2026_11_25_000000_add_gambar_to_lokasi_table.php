<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Foto lokasi direktori (opsional), diunggah dari admin Direktori -> Lokasi, tampil di halaman /direktori.
   * Dijaga hasColumn supaya aman dijalankan di database hasil impor.
   */
  public function up(): void
  {
    if (Schema::hasColumn('lokasi', 'gambar')) {
      return;
    }

    Schema::table('lokasi', function (Blueprint $table) {
      $table->string('gambar')->nullable()->after('nama');
    });
  }

  public function down(): void
  {
    if (Schema::hasColumn('lokasi', 'gambar')) {
      Schema::table('lokasi', fn (Blueprint $table) => $table->dropColumn('gambar'));
    }
  }
};
