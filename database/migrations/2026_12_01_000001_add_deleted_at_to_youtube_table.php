<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video YouTube: hapus lunak. Video dari kanal masuk otomatis (App\Support\KanalYoutube); video yang dihapus admin tetap
 * tercatat (deleted_at) supaya sinkron berikutnya tidak memasukkannya lagi.
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      if (! Schema::hasColumn('youtube', 'deleted_at')) {
        $table->softDeletes();
      }
    });
  }

  public function down(): void
  {
    Schema::table('youtube', function (Blueprint $table) {
      if (Schema::hasColumn('youtube', 'deleted_at')) {
        $table->dropSoftDeletes();
      }
    });
  }
};
