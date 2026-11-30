<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan Keuangan (/laporan-keuangan; dikelola admin IPKD di /admin-ipkd/laporan-keuangan). Tiap entri memakai berkas
 * unggahan sendiri (`lampiran`) atau menautkan dokumen IPKD (`dokumen_ipkd_id`, tanpa salinan berkas). Tanpa foreign key:
 * `dokumen_ipkd.id` di database produksi (dari dump) bertipe INT bertanda, di instalasi baru BIGINT tak bertanda.
 *
 * Isian awal: dokumen IPKD berlampiran yang judulnya dokumen keuangan, ditautkan (aturan judul di bawah; dulu dipakai
 * halaman publik untuk memilah). Admin IPKD tinggal memeriksa dan melengkapi keterangan (mis. opini WTP).
 */
return new class extends Migration
{
  /** Jenis menurut judul IPKD; judul masuk ke jenis pertama yang polanya cocok (huruf kecil). */
  private const POLA = [
    'lkpd'               => ['laporan keuangan pemerintah daerah'],
    'opini-bpk'          => ['opini badan pemeriksa keuangan', 'opini bpk'],
    'pertanggungjawaban' => ['pertanggungjawaban pelaksanaan apbd'],
    'apbd'               => ['apbd', 'apdb'],
    'bumd'               => ['laporan keuangan bumd'],
  ];

  public function up(): void
  {
    // Tabel sudah ada tanpa catatan di `migrations` (riwayat di server tidak lengkap): lewati, isian awalnya juga.
    if (Schema::hasTable('laporan_keuangan')) {
      return;
    }

    Schema::create('laporan_keuangan', function (Blueprint $table) {
      $table->id();
      $table->string('jenis', 30);
      $table->string('judul');
      $table->string('tahun_anggaran', 4);
      $table->date('tgl_disahkan')->nullable();
      $table->date('tgl_publish')->nullable();
      $table->string('keterangan')->nullable();
      $table->unsignedBigInteger('dokumen_ipkd_id')->nullable()->index();
      $table->string('lampiran')->nullable();
      $table->unsignedInteger('total_lihat')->default(0);
      $table->unsignedInteger('total_unduh')->default(0);
      $table->timestamps();
      $table->index(['tahun_anggaran', 'jenis']);
    });

    if (! Schema::hasTable('dokumen_ipkd')) {
      return;
    }

    $baris = DB::table('dokumen_ipkd')->whereNotNull('lampiran')->where('lampiran', '!=', '')->whereNotNull('tahun_pelaporan')
      ->orderBy('id')->get()
      ->map(function ($d) {
        $judul = mb_strtolower($d->judul);
        $jenis = collect(self::POLA)->search(fn ($pola) => collect($pola)->contains(fn ($p) => str_contains($judul, $p)));

        return $jenis === false ? null : [
          'jenis'           => $jenis,
          'judul'           => $d->judul,
          'tahun_anggaran'  => (string) $d->tahun_pelaporan,
          'tgl_disahkan'    => $d->tgl_disahkan,
          'tgl_publish'     => $d->tgl_publish,
          'dokumen_ipkd_id' => $d->id,
          'created_at'      => now(),
          'updated_at'      => now(),
        ];
      })
      ->filter()
      ->values()
      ->all();

    if ($baris) {
      DB::table('laporan_keuangan')->insert($baris);
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('laporan_keuangan');
  }
};
