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
    if (Schema::hasTable('pengaturan')) {
      return;
    }

    Schema::create('pengaturan', function (Blueprint $table) {
      $table->id();
      $table->string('label');
      $table->string('slug');
      $table->text('value');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('pengaturan');
  }
};
