<?php

namespace App\Console\Commands;

use App\Models\Youtube;
use App\Support\JudulYoutube;
use Illuminate\Console\Command;

/** Mengisi judul video YouTube yang masih kosong dari oEmbed YouTube (sekali jalan untuk data lama). */
class IsiJudulYoutube extends Command
{
  protected $signature = 'youtube:isi-judul';

  protected $description = 'Isi judul video YouTube yang kosong dari YouTube (oEmbed)';

  public function handle(): int
  {
    $kosong = Youtube::whereNull('judul')->orWhere('judul', '')->get();
    if ($kosong->isEmpty()) {
      $this->info('Semua video sudah berjudul.');
      return self::SUCCESS;
    }

    foreach ($kosong as $video) {
      $judul = JudulYoutube::ambil($video->link);
      if ($judul) {
        $video->judul = $judul;
        $video->saveQuietly();
        $this->line("✓ {$video->link}: $judul");
      } else {
        $this->warn("✗ {$video->link}: judul tidak didapat (isi manual di admin).");
      }
    }

    return self::SUCCESS;
  }
}
