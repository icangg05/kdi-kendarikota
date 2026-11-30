<?php

namespace App\Console\Commands;

use App\Models\Youtube;
use Illuminate\Console\Command;

/** Mengisi tanggal unggah & deskripsi video YouTube yang masih kosong dari halaman YouTube (sekali jalan untuk data lama). */
class LengkapiYoutube extends Command
{
  protected $signature = 'youtube:lengkapi';

  protected $description = 'Isi tanggal unggah dan deskripsi video YouTube yang kosong dari YouTube';

  public function handle(): int
  {
    $kurang = Youtube::whereNull('tanggal')->orWhereNull('deskripsi')->orWhere('deskripsi', '')->get();
    if ($kurang->isEmpty()) {
      $this->info('Semua video sudah bertanggal dan berdeskripsi.');

      return self::SUCCESS;
    }

    foreach ($kurang as $video) {
      $video->lengkapiDariYoutube();
      $video->saveQuietly();

      $tanggal = $video->tanggal?->toDateString() ?? 'tanpa tanggal';
      $deskripsi = filled($video->deskripsi) ? mb_strlen($video->deskripsi) . ' karakter' : 'tanpa deskripsi';
      ($video->tanggal && filled($video->deskripsi) ? $this->line(...) : $this->warn(...))("{$video->link}: $tanggal, $deskripsi");
    }

    return self::SUCCESS;
  }
}
