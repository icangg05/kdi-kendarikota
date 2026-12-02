<?php

namespace App\Support;

use App\Models\Youtube;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

use function Illuminate\Support\defer;

/**
 * Video Kegiatan otomatis dari kanal YouTube resmi (config services.youtube.kanal) lewat feed RSS publiknya, tanpa kunci
 * API. Setiap penarikan hanya memperhatikan JUMLAH video terbaru kanal (feed sendiri memuat 15); video yang lebih lama
 * ditambah manual di /admin/youtube. Yang ditambahkan hanya
 * video yang belum pernah tercatat, termasuk yang sudah dihapus admin (SoftDeletes di model), jadi suntingan dan hapusan
 * admin tidak ditimpa. Judul, tanggal unggah (WITA) dan deskripsi diambil dari feed itu juga.
 *
 * Dipicu saat beranda atau halaman Video dibuka, paling sering sekali per JEDA_MENIT dan setelah respons terkirim, jadi
 * server tidak memerlukan cron. Manual: tombol "Ambil dari YouTube" di /admin/youtube atau php artisan youtube:sinkron
 * (keduanya juga memulihkan video kanal yang pernah dihapus).
 */
final class KanalYoutube
{
  public const FEED = 'https://www.youtube.com/feeds/videos.xml';

  /** Jeda sinkron otomatis: 4 jam (permintaan admin; 1 jam terlalu sering). */
  public const JEDA_MENIT = 240;

  /** Jumlah video terbaru kanal yang diperhatikan setiap penarikan. */
  public const JUMLAH = 10;

  private const KUNCI = 'youtube_sinkron';

  /** Sinkron di latar bila sudah lewat JEDA_MENIT sejak percobaan terakhir; gagal tidak mengganggu halaman. */
  public static function sinkronBilaPerlu(): void
  {
    // Cache::add atomik: hanya permintaan pertama dalam satu jeda yang lanjut, walau banyak pengunjung bersamaan.
    if (! config('services.youtube.sinkron') || ! Cache::add(self::KUNCI, now()->toIso8601String(), now()->addMinutes(self::JEDA_MENIT))) {
      return;
    }

    defer(fn () => rescue(fn () => self::sinkron(), function (\Throwable $e) {
      Log::warning('Sinkron video kanal YouTube gagal: ' . $e->getMessage());

      return null;
    }, false));
  }

  /**
   * Tambahkan video kanal yang belum ada di daftar, tanpa ganda: video yang sudah tampil dilewati, tidak ditimpa.
   * Video yang pernah dihapus admin: otomatis (bawaan) dibiarkan terhapus; `$kembalikanTerhapus` (tombol "Ambil dari
   * YouTube" di admin, perintah youtube:sinkron) memulihkan baris lamanya, bukan membuat baris baru. Galat jaringan/feed
   * dilempar.
   *
   * @return array{baru:int, dikembalikan:int}
   */
  public static function sinkron(bool $kembalikanTerhapus = false): array
  {
    $xml = Http::timeout(5)
      ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; PortalKotaKendari/1.0)'])
      ->get(self::FEED, ['channel_id' => config('services.youtube.kanal')])
      ->throw()->body();

    // JUMLAH video terbaru; ID ganda di feed sekalipun hanya sekali diproses.
    $feed = collect(self::bacaFeed($xml))->sortByDesc('terbit')->unique('link')->take(self::JUMLAH)->keyBy('link');

    // Dikunci: klik tombol berulang atau tombol bersamaan dengan sinkron otomatis tidak menghasilkan baris kembar.
    return Cache::lock(self::KUNCI . ':tulis', 30)->block(10, function () use ($feed, $kembalikanTerhapus) {
      $hasil = ['baru' => 0, 'dikembalikan' => 0];
      $tampil = Youtube::whereIn('link', $feed->keys())->pluck('link')->all();
      $terhapus = Youtube::onlyTrashed()->whereIn('link', $feed->keys())->orderByDesc('id')->get()->unique('link')->keyBy('link');

      // Terlama dulu: video bertanggal sama tetap urut benar di scopeTerbaru (tanggal, lalu id).
      foreach ($feed->except($tampil)->sortBy('terbit') as $link => $video) {
        $data = Arr::except($video, 'terbit');
        // Tanpa event (…Quietly): hook saving model tidak perlu mengambil judul/tanggal/deskripsi lagi dari YouTube.
        if ($lama = $terhapus->get($link)) {
          if ($kembalikanTerhapus) {
            // Suntingan admin dipertahankan; hanya isian yang kosong dilengkapi dari feed.
            $lama->fill(array_filter($data, fn ($nilai, $kolom) => blank($lama->{$kolom}), ARRAY_FILTER_USE_BOTH))->restoreQuietly();
            $hasil['dikembalikan']++;
          }

          continue;
        }

        (new Youtube($data))->saveQuietly();
        $hasil['baru']++;
      }

      return $hasil;
    });
  }

  /**
   * Isi feed Atom kanal: video biasa saja (Shorts dilewati, kisi video berformat 16:9).
   *
   * @return list<array{link:string, judul:?string, tanggal:string, deskripsi:?string, terbit:int}>
   */
  public static function bacaFeed(string $xml): array
  {
    $lama = libxml_use_internal_errors(true);
    try {
      $akar = simplexml_load_string($xml, options: LIBXML_NONET | LIBXML_NOCDATA);
    } finally {
      libxml_clear_errors();
      libxml_use_internal_errors($lama);
    }
    if ($akar === false) {
      throw new RuntimeException('Feed kanal YouTube tidak terbaca.');
    }

    $hasil = [];
    foreach ($akar->entry as $entri) {
      $id = trim((string) $entri->children('http://www.youtube.com/xml/schemas/2015')->videoId);
      $terbit = trim((string) $entri->published);
      if (! Youtube::idSah($id) || $terbit === '' || str_contains((string) $entri->link['href'], '/shorts/')) {
        continue;
      }

      $waktu = Carbon::parse($terbit);
      $judul = trim((string) $entri->title);
      $deskripsi = trim((string) $entri->children('http://search.yahoo.com/mrss/')->group->description);
      $hasil[] = [
        'link' => $id,
        'judul' => $judul !== '' ? mb_substr($judul, 0, 255) : null,
        'tanggal' => $waktu->copy()->setTimezone(Waktu::TZ)->toDateString(),
        'deskripsi' => $deskripsi !== '' ? mb_substr($deskripsi, 0, 5000) : null,
        'terbit' => $waktu->getTimestamp(),
      ];
    }

    return $hasil;
  }
}
