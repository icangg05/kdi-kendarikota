<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Popup beranda: gambar informasi (opsional bertautan) yang muncul saat pengunjung membuka beranda. Hanya satu yang
 * aktif (lihat App\Models\Popup). Sekaligus memasang popup contoh Porprov XV Sultra 2026 (gambar dari database/data).
 */
return new class extends Migration
{
  private const CONTOH = 'popup/porprov-xv-sultra-2026.webp';

  public function up(): void
  {
    // Tabel sudah ada tanpa catatan di `migrations` (riwayat di server tidak lengkap): lewati, termasuk popup contohnya.
    if (Schema::hasTable('popup')) {
      return;
    }

    Schema::create('popup', function (Blueprint $table) {
      $table->id();
      $table->string('judul', 150);
      $table->string('gambar');
      $table->string('tautan', 500)->nullable();
      $table->boolean('aktif')->default(false);
      $table->timestamps();
    });

    $sumber = database_path('data/popup-porprov-xv-2026.webp');

    // Popup contoh hanya dipasang bila gambarnya berhasil disalin (disk public tidak melempar galat bila storage tidak
    // bisa ditulis), supaya tidak muncul popup bergambar rusak.
    if (is_file($sumber) && Storage::disk('public')->put(self::CONTOH, file_get_contents($sumber))) {
      DB::table('popup')->insert([
        'judul' => 'Porprov XV Sulawesi Tenggara 2026, Kota Kendari tuan rumah, 6–12 Desember 2026',
        'gambar' => self::CONTOH,
        'tautan' => '/porprov2026',
        'aktif' => true,
        'created_at' => now(),
        'updated_at' => now(),
      ]);
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('popup');
    Storage::disk('public')->delete(self::CONTOH);
  }
};
