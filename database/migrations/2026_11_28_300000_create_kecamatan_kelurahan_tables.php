<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demografi Kota Kendari (peta beranda & halaman /profil/demografi; kelola di /admin/demografi): 11 kecamatan dan 65
 * kelurahan dengan kode Kepmendagri No. 300.2.2-2430 Tahun 2025, beserta luas wilayahnya. Batas wilayah ada di
 * resources/data/peta-kendari.json. Hanya luas yang dikelola (bukan penduduk) supaya admin tidak perlu mengisi banyak angka.
 *
 * Data awal dari BPS Kota Kendari, "Kota Kendari Dalam Angka 2025", Tabel 1.1.1–1.1.13 (sumber Kantor Pertanahan
 * Kota Kendari/ATR-BPN); jumlah luas kelurahan = luas kecamatan, total 270,14 km².
 */
return new class extends Migration
{
  public function up(): void
  {
    // Tiap tabel dijaga hasTable (riwayat `migrations` di server tidak lengkap): tabel yang sudah ada dilewati beserta
    // data awalnya, jadi aman juga bila sebelumnya berhenti setelah kecamatan dibuat.
    $buatKecamatan = ! Schema::hasTable('kecamatan');
    $buatKelurahan = ! Schema::hasTable('kelurahan');

    if ($buatKecamatan) {
      Schema::create('kecamatan', function (Blueprint $table) {
        $table->id();
        $table->string('kode', 10)->unique();
        $table->string('nama', 60);
        $table->string('ibukota', 60)->nullable();
        $table->decimal('luas_km2', 8, 2)->nullable();
        $table->timestamps();
      });
    }

    if ($buatKelurahan) {
      Schema::create('kelurahan', function (Blueprint $table) {
        $table->id();
        $table->foreignId('kecamatan_id')->constrained('kecamatan')->cascadeOnDelete();
        $table->string('kode', 15)->unique();
        $table->string('nama', 60);
        $table->decimal('luas_km2', 8, 2)->nullable();
        $table->timestamps();
      });
    }

    $kecamatan = [
      ['74.71.01', 'Mandonga', 'Wawombalata', 23.63],
      ['74.71.02', 'Kendari', 'Kandai', 17.27],
      ['74.71.03', 'Baruga', 'Watubangga', 44.38],
      ['74.71.04', 'Poasia', 'Rahandouna', 37.51],
      ['74.71.05', 'Kendari Barat', 'Punggaloba', 21.25],
      ['74.71.06', 'Abeli', 'Anggalomelai', 16.05],
      ['74.71.07', 'Wua-Wua', 'Anawai', 11.82],
      ['74.71.08', 'Kadia', 'Kadia', 6.56],
      ['74.71.09', 'Puuwatu', 'Puuwatu', 39.88],
      ['74.71.10', 'Kambu', 'Padaleu', 25.35],
      ['74.71.11', 'Nambo', 'Nambo', 26.44],
    ];

    $kelurahan = [
      ['74.71.01.1005', 'Mandonga', 1.46],
      ['74.71.01.1006', 'Korumba', 2.26],
      ['74.71.01.1007', 'Labibia', 11.3],
      ['74.71.01.1008', 'Wawombalata', 6.11],
      ['74.71.01.1009', 'Alolama', 1.33],
      ['74.71.01.1010', 'Anggilowu', 1.17],
      ['74.71.02.1009', 'Kandai', 0.26],
      ['74.71.02.1010', 'Gunung Jati', 2.2],
      ['74.71.02.1011', 'Kampung Salo', 0.14],
      ['74.71.02.1012', 'Mangga Dua', 5.01],
      ['74.71.02.1013', 'Kendari Caddi', 0.41],
      ['74.71.02.1014', 'Kassilampe', 0.85],
      ['74.71.02.1015', 'Mata', 3.46],
      ['74.71.02.1016', 'Purirano', 2.82],
      ['74.71.02.1017', 'Jati Mekar', 2.12],
      ['74.71.03.1001', 'Baruga', 22.01],
      ['74.71.03.1002', 'Lepo Lepo', 5.44],
      ['74.71.03.1007', 'Watubangga', 13.68],
      ['74.71.03.1008', 'Wundudopi', 3.25],
      ['74.71.04.1003', 'Andonohu', 11.75],
      ['74.71.04.1004', 'Rahandouna', 9.12],
      ['74.71.04.1005', 'Anggoeya', 11.68],
      ['74.71.04.1006', 'Matabubu', 2.27],
      ['74.71.04.1021', 'Wundumbatu', 2.69],
      ['74.71.05.1001', 'Kemaraya', 4.9],
      ['74.71.05.1002', 'Watu-Watu', 1.85],
      ['74.71.05.1003', 'Tipulu', 3.5],
      ['74.71.05.1004', 'Punggaloba', 3.66],
      ['74.71.05.1005', 'Benu Benua', 2.08],
      ['74.71.05.1006', 'Sodohoa', 2.08],
      ['74.71.05.1007', 'Sanua', 1.94],
      ['74.71.05.1008', 'Dapu Dapura', 0.21],
      ['74.71.05.1009', 'Lahundape', 1.03],
      ['74.71.06.1001', 'Puday', 0.79],
      ['74.71.06.1002', 'Lapulu', 0.61],
      ['74.71.06.1003', 'Abeli', 2.37],
      ['74.71.06.1004', 'Benuanirae', 9.33],
      ['74.71.06.1006', 'Anggalomelai', 1.62],
      ['74.71.06.1007', 'Talia', 0.84],
      ['74.71.06.1008', 'Poasia', 0.49],
      ['74.71.07.1001', 'Wua Wua', 4.56],
      ['74.71.07.1002', 'Bonggoeya', 2.3],
      ['74.71.07.1003', 'Mataiwoi', 1.02],
      ['74.71.07.1004', 'Anawai', 3.94],
      ['74.71.08.1001', 'Kadia', 2.33],
      ['74.71.08.1002', 'Bende', 2.47],
      ['74.71.08.1003', 'Pondambea', 0.63],
      ['74.71.08.1004', 'Wowawanggu', 0.71],
      ['74.71.08.1005', 'Anaiwoi', 0.42],
      ['74.71.09.1001', 'Puuwatu', 11.47],
      ['74.71.09.1002', 'Watulondo', 10.1],
      ['74.71.09.1003', 'Punggolaka', 4.22],
      ['74.71.09.1004', 'Tobuuha', 1.65],
      ['74.71.09.1005', 'Abeli Dalam', 5.07],
      ['74.71.09.1006', 'Lalodati', 7.37],
      ['74.71.10.1001', 'Kambu', 6.02],
      ['74.71.10.1002', 'Mokoau', 13.71],
      ['74.71.10.1003', 'Padaleu', 2.95],
      ['74.71.10.1004', 'Lalolara', 2.67],
      ['74.71.11.1001', 'Tobimeita', 8.23],
      ['74.71.11.1002', 'Petoaha', 3.47],
      ['74.71.11.1003', 'Nambo', 5.97],
      ['74.71.11.1004', 'Bungkutoko', 1.76],
      ['74.71.11.1005', 'Sambuli', 5.09],
      ['74.71.11.1006', 'Tondonggeu', 1.92],
    ];

    $sekarang = now();
    if ($buatKecamatan) {
      foreach ($kecamatan as [$kode, $nama, $ibukota, $luas]) {
        DB::table('kecamatan')->insert([
          'kode' => $kode, 'nama' => $nama, 'ibukota' => $ibukota, 'luas_km2' => $luas, 'created_at' => $sekarang, 'updated_at' => $sekarang,
        ]);
      }
    }

    if ($buatKelurahan) {
      // Kelurahan yang kode kecamatannya tidak ada di tabel kecamatan dilewati, bukan menggagalkan migrasi.
      $idKecamatan = DB::table('kecamatan')->pluck('id', 'kode');
      $baris = array_filter($kelurahan, fn (array $k) => isset($idKecamatan[substr($k[0], 0, 8)]));

      DB::table('kelurahan')->insert(array_map(fn (array $k) => [
        'kecamatan_id' => $idKecamatan[substr($k[0], 0, 8)], 'kode' => $k[0], 'nama' => $k[1], 'luas_km2' => $k[2],
        'created_at' => $sekarang, 'updated_at' => $sekarang,
      ], array_values($baris)));
    }

    // Sumber data luas (tampil di bawah peta; diubah di /admin/demografi). Slug pengaturan tidak unik: cek dulu.
    if (! DB::table('pengaturan')->where('slug', 'demografi_sumber')->exists()) {
      DB::table('pengaturan')->insert([
        'label' => 'Demografi: Sumber data', 'slug' => 'demografi_sumber',
        'value' => 'Kantor Pertanahan Kota Kendari (ATR/BPN), dalam Kota Kendari Dalam Angka 2025 (BPS)',
      ]);
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('kelurahan');
    Schema::dropIfExists('kecamatan');
    DB::table('pengaturan')->where('slug', 'demografi_sumber')->delete();
  }
};
