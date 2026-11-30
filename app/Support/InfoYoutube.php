<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Tanggal unggah dan deskripsi video YouTube dari halaman tontonnya (tanpa kunci API): meta itemprop="datePublished"
 * dan "shortDescription" di data pemutar. Kosong bila gagal/dihapus/privat; judul tetap lewat JudulYoutube (oEmbed).
 */
final class InfoYoutube
{
  /** @return array{tanggal:?string, deskripsi:?string} tanggal Y-m-d (WITA) */
  public static function ambil(string $id): array
  {
    $kosong = ['tanggal' => null, 'deskripsi' => null];

    return rescue(function () use ($id, $kosong) {
      $html = Http::timeout(8)
        ->withHeaders(['Accept-Language' => 'id-ID,id;q=0.9', 'User-Agent' => 'Mozilla/5.0 (compatible; PortalKotaKendari/1.0)'])
        ->get('https://www.youtube.com/watch', ['v' => $id])
        ->throw()->body();

      return [
        'tanggal' => self::tanggal($html),
        'deskripsi' => self::deskripsi($html),
      ] + $kosong;
    }, $kosong, false);
  }

  public static function tanggal(string $html): ?string
  {
    if (! preg_match('/<meta itemprop="(?:datePublished|uploadDate)" content="([^"]+)"/', $html, $m)) {
      return null;
    }

    return rescue(fn () => Carbon::parse($m[1])->setTimezone(Waktu::TZ)->toDateString(), null, false);
  }

  public static function deskripsi(string $html): ?string
  {
    if (! preg_match('/"shortDescription":"((?:[^"\\\\]|\\\\.)*)"/', $html, $m)) {
      return null;
    }

    $teks = json_decode('"' . $m[1] . '"');

    return is_string($teks) && trim($teks) !== '' ? mb_substr(trim($teks), 0, 5000) : null;
  }
}
