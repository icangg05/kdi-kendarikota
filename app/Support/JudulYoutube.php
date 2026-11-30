<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/** Judul video YouTube lewat oEmbed publik (tanpa kunci API). Null bila gagal/dihapus/privat. */
final class JudulYoutube
{
  public const OEMBED = 'https://www.youtube.com/oembed';

  public static function ambil(string $id): ?string
  {
    return rescue(function () use ($id) {
      $judul = Http::timeout(5)->acceptJson()
        ->get(self::OEMBED, ['url' => "https://www.youtube.com/watch?v=$id", 'format' => 'json'])
        ->throw()->json('title');

      return filled($judul) ? mb_substr(trim($judul), 0, 255) : null;
    }, null, false);
  }
}
