<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Foto/poster (opsional) untuk Agenda dan Pengumuman, diunggah dari admin Menu Event, tampil di /event/agenda dan
   * /event/pengumuman. Dijaga hasColumn supaya aman dijalankan di database hasil impor.
   */
  public function up(): void
  {
    foreach (['agenda' => 'nama', 'pengumuman' => 'judul'] as $tabel => $setelah) {
      if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, 'gambar')) {
        Schema::table($tabel, fn (Blueprint $table) => $table->string('gambar')->nullable()->after($setelah));
      }
    }
  }

  public function down(): void
  {
    foreach (['agenda', 'pengumuman'] as $tabel) {
      if (Schema::hasColumn($tabel, 'gambar')) {
        Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('gambar'));
      }
    }
  }
};
