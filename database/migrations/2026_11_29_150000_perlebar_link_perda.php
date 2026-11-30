<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom `link` perda diperlebar 150 → 255 (sama dengan arsip & statistik): kini berisi tautan atau path berkas unggahan
 * "dokumen/perda/...", dan validasi form mengizinkan sampai 255 karakter.
 */
return new class extends Migration
{
  public function up(): void
  {
    Schema::table('perda', fn (Blueprint $table) => $table->string('link', 255)->nullable()->change());
  }

  public function down(): void
  {
    Schema::table('perda', fn (Blueprint $table) => $table->string('link', 150)->nullable()->change());
  }
};
