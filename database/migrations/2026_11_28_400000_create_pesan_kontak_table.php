<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pesan dari form kontak di dasar beranda; dibaca di /admin/pesan (tandai dibaca, hapus). */
return new class extends Migration
{
  public function up(): void
  {
    // Tabel sudah ada tanpa catatan di `migrations` (riwayat di server tidak lengkap): lewati.
    if (Schema::hasTable('pesan_kontak')) {
      return;
    }

    Schema::create('pesan_kontak', function (Blueprint $table) {
      $table->id();
      $table->string('nama', 100);
      $table->string('email', 150);
      $table->string('telepon', 30)->nullable();
      $table->string('subjek', 150);
      $table->text('pesan');
      $table->timestamp('dibaca_pada')->nullable();
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('pesan_kontak');
  }
};
