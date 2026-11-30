<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Video YouTube: judul (tampil di beranda & halaman Video Kegiatan) dan pilihan "Tampil di beranda" (maks. 5). */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      if (! Schema::hasColumn('youtube', 'judul')) {
        $table->string('judul')->nullable()->after('id');
      }
      if (! Schema::hasColumn('youtube', 'tampil_beranda')) {
        $table->boolean('tampil_beranda')->default(false)->after('link');
      }
    });
  }

  public function down(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      foreach (['judul', 'tampil_beranda'] as $kolom) {
        if (Schema::hasColumn('youtube', $kolom)) {
          $table->dropColumn($kolom);
        }
      }
    });
  }
};
