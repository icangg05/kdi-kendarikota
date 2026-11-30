<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    // Database dari dump produksi sudah punya tabel ini tanpa catatan di tabel `migrations`: lewati, supaya
    // `php artisan migrate --force` tidak gagal "table already exists". Instalasi baru tetap membuatnya.
    if (Schema::hasTable('jabatan')) {
      return;
    }

    Schema::create('jabatan', function (Blueprint $table) {
      $table->id();
      $table->string('nama', 30);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('jabatan');
  }
};
