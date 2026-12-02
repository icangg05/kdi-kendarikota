<?php

namespace App\Console\Commands;

use App\Support\KanalYoutube;
use Illuminate\Console\Command;

/**
 * Mengambil video dari kanal YouTube resmi sekarang juga, sama dengan tombol "Ambil dari YouTube" di admin (biasanya
 * otomatis tiap 4 jam, lihat App\Support\KanalYoutube): yang belum ada ditambahkan, yang pernah dihapus dikembalikan.
 */
class SinkronYoutube extends Command
{
  protected $signature = 'youtube:sinkron';

  protected $description = 'Tambahkan 10 video terbaru kanal YouTube resmi yang belum ada di Video Kegiatan';

  public function handle(): int
  {
    try {
      ['baru' => $baru, 'dikembalikan' => $kembali] = KanalYoutube::sinkron(kembalikanTerhapus: true);
    } catch (\Throwable $e) {
      $this->error('Feed kanal YouTube tidak bisa diambil: ' . $e->getMessage());

      return self::FAILURE;
    }

    $this->info($baru + $kembali > 0
      ? "$baru video baru ditambahkan, $kembali video yang pernah dihapus dikembalikan."
      : 'Tidak ada video baru di kanal.');

    return self::SUCCESS;
  }
}
