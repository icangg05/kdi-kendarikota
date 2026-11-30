<?php

namespace App\Support;

use Google\Analytics\Data\V1beta\Metric;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Analytics\Analytics;
use Spatie\Analytics\AnalyticsClient;
use Spatie\Analytics\Period;

/**
 * Angka pengunjung dari Google Analytics untuk panel Statistik pengunjung di footer.
 *
 * - hariIni: pengguna aktif hari ini (WITA), cache 10 menit.
 * - total: jumlah pengunjung harian sejak MULAI (pengunjung hari ini ikut menambah total), cache 1 jam.
 * - online: pengguna aktif 30 menit terakhir (laporan realtime GA), cache 2 menit.
 *
 * Klien GA dibuat tanpa cache bawaan paket (24 jam) supaya angka hari ini dan online tidak macet. Realtime dipanggil
 * langsung tanpa rentang menit (bawaan GA = 30 menit terakhir) karena Period::toMinuteRange() milik spatie keliru
 * mengisi endMinutesAgo dengan menit pada jam, sehingga ditolak GA di sebagian besar menit.
 *
 * Tiap angka diambil terpisah: satu gagal tidak menjatuhkan yang lain. Bila ketiganya gagal (Google tidak terjangkau),
 * total & hari ini memakai nilai terakhir yang berhasil, online kosong (tidak ditebak), dan percobaan ulang ditunda
 * 10 menit supaya pengunjung tidak ikut menunggu timeout.
 */
final class StatistikPengunjung
{
  /** Awal hitungan total (properti GA4 portal ini). */
  public const MULAI = '2025-01-01';

  private const TERAKHIR = 'statistik_pengunjung_terakhir';
  private const JEDA     = 'statistik_pengunjung_jeda';

  /** @return array{hariIni:?int, total:?int, online:?int} */
  public static function ambil(): array
  {
    $cache = Cache::store('file');
    $hariIni = now(Waktu::TZ);
    $tanggal = $hariIni->toDateString();
    $terakhir = rescue(fn () => $cache->get(self::TERAKHIR), null, false) ?? [];
    $jeda = rescue(fn () => $cache->has(self::JEDA), false, false);

    $klien = null;
    $ga = function () use (&$klien): AnalyticsClient {
      return $klien ??= app(AnalyticsClient::class)->setCacheLifeTimeInMinutes(0);
    };
    $laporan = fn () => new Analytics($ga(), (string) config('analytics.property_id'));
    $ambil = fn (string $kunci, Carbon $sampai, callable $hitung) => $jeda
      ? null
      : rescue(fn () => $cache->remember($kunci, $sampai, $hitung), null, false);

    $hasil = [
      'total' => $ambil('statistik_pengunjung_total', now()->addHour(), fn () => (int) $laporan()
        ->get(Period::create(Carbon::parse(self::MULAI, Waktu::TZ), $hariIni), ['activeUsers'], ['date'], 5000)
        ->sum('activeUsers')),
      'hariIni' => $ambil("statistik_pengunjung_hari_$tanggal", now()->addMinutes(10), fn () => (int) $laporan()
        ->get(Period::create($hariIni->copy()->startOfDay(), $hariIni), ['activeUsers'])
        ->sum('activeUsers')),
      'online' => $ambil('statistik_pengunjung_online', now()->addMinutes(2), fn () => self::online($ga())),
    ];

    if (! $jeda && $hasil === ['total' => null, 'hariIni' => null, 'online' => null]) {
      rescue(fn () => $cache->put(self::JEDA, true, now()->addMinutes(10)), report: false);
    }

    if ($hasil['total'] !== null || $hasil['hariIni'] !== null) {
      $baru = ['total' => $hasil['total'] ?? $terakhir['total'] ?? null, 'hariIni' => $hasil['hariIni'], 'tanggal' => $tanggal];
      rescue(fn () => $cache->forever(self::TERAKHIR, $baru), report: false);
    }

    return [
      'total' => $hasil['total'] ?? $terakhir['total'] ?? null,
      // Angka "hari ini" lama hanya berlaku pada hari yang sama.
      'hariIni' => $hasil['hariIni'] ?? (($terakhir['tanggal'] ?? null) === $tanggal ? ($terakhir['hariIni'] ?? null) : null),
      'online' => $hasil['online'],
    ];
  }

  /** Pengguna aktif 30 menit terakhir (laporan realtime tanpa minute_ranges = bawaan GA). */
  private static function online(AnalyticsClient $klien): int
  {
    $respons = $klien->runRealtimeReport([
      'property' => 'properties/' . config('analytics.property_id'),
      'metrics' => [new Metric(['name' => 'activeUsers'])],
    ]);

    $jumlah = 0;
    foreach ($respons->getRows() as $baris) {
      $jumlah += (int) $baris->getMetricValues()[0]->getValue();
    }

    return $jumlah;
  }
}
