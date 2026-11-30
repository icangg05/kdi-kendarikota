<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Urutan kategori direktori (1..N) yang diatur admin dengan seret-lepas; menu Direktori di portal mengikutinya.
 * Dinomori menurut id, urutan menu navbar sebelumnya, sehingga tampilan portal tidak berubah.
 */
return new class extends Migration
{
  public function up(): void
  {
    if (! Schema::hasColumn('direktori', 'urutan')) {
      Schema::table('direktori', function (Blueprint $table) {
        $table->unsignedInteger('urutan')->default(0)->after('icon');
      });
    }

    DB::transaction(function () {
      foreach (DB::table('direktori')->orderBy('urutan')->orderBy('id')->pluck('id') as $i => $id) {
        DB::table('direktori')->where('id', $id)->update(['urutan' => $i + 1]);
      }
    });
  }

  public function down(): void
  {
    if (Schema::hasColumn('direktori', 'urutan')) {
      Schema::table('direktori', fn (Blueprint $table) => $table->dropColumn('urutan'));
    }
  }
};
