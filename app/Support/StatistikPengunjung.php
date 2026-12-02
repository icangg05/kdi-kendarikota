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
 *
 * Footer memakai tersimpan() (hanya baca cache, tanpa Google) supaya angka tampil bersama halaman; bila ada angka yang
 * kedaluwarsa, widget memanggil ambil() lewat request Livewire terpisah setelah halaman tampil.
 */
final class StatistikPengunjung
{
  /** Awal hitungan total (properti GA4 portal ini). */
  public const MULAI = '2025-01-01';

  private const TERAKHIR = 'statistik_pengunjung_terakhir';
  private const JEDA     = 'statistik_pengunjung_jeda';
  private const TOTAL    = 'statistik_pengunjung_total';
  private const ONLINE   = 'statistik_pengunjung_online';

  /** Angka online terakhir masih ditampilkan sementara (sebelum diperbarui) bila diukur paling lama sekian menit lalu. */
  private const ONLINE_BERLAKU_MENIT = 30;

  private static function kunciHariIni(string $tanggal): string
  {
    return "statistik_pengunjung_hari_$tanggal";
  }

  /**
   * Angka terakhir yang berhasil diambil, langsung dari cache tanpa memanggil Google (cepat, untuk render halaman).
   * `perluDiperbarui` = ada angka yang cache-nya kedaluwarsa, jadi ambil() perlu dipanggil (kecuali Google sedang jeda).
   *
   * @return array{hariIni:?int, total:?int, online:?int, perluDiperbarui:bool}
   */
  public static function tersimpan(): array
  {
    $cache = Cache::store('file');
    $sekarang = now(Waktu::TZ);
    $tanggal = $sekarang->toDateString();
    $terakhir = rescue(fn () => $cache->get(self::TERAKHIR), null, false) ?? [];
    $jeda = rescue(fn () => $cache->has(self::JEDA), false, false);
    $onlineBerlaku = ! $jeda && ($terakhir['onlinePada'] ?? 0) >= $sekarang->getTimestamp() - self::ONLINE_BERLAKU_MENIT * 60;

    return [
      'total' => $terakhir['total'] ?? null,
      'hariIni' => ($terakhir['tanggal'] ?? null) === $tanggal ? ($terakhir['hariIni'] ?? null) : null,
      'online' => $onlineBerlaku ? ($terakhir['online'] ?? null) : null,
      'perluDiperbarui' => ! $jeda && rescue(fn () => ! ($cache->has(self::TOTAL) && $cache->has(self::kunciHariIni($tanggal))
        && $cache->has(self::ONLINE)), true, false),
    ];
  }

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
      'total' => $ambil(self::TOTAL, now()->addHour(), fn () => (int) $laporan()
        ->get(Period::create(Carbon::parse(self::MULAI, Waktu::TZ), $hariIni), ['activeUsers'], ['date'], 5000)
        ->sum('activeUsers')),
      'hariIni' => $ambil(self::kunciHariIni($tanggal), now()->addMinutes(10), fn () => (int) $laporan()
        ->get(Period::create($hariIni->copy()->startOfDay(), $hariIni), ['activeUsers'])
        ->sum('activeUsers')),
      'online' => $ambil(self::ONLINE, now()->addMinutes(2), fn () => self::online($ga())),
    ];

    if (! $jeda && $hasil === ['total' => null, 'hariIni' => null, 'online' => null]) {
      rescue(fn () => $cache->put(self::JEDA, true, now()->addMinutes(10)), report: false);
    }

    $hasil = [
      'total' => $hasil['total'] ?? $terakhir['total'] ?? null,
      // Angka "hari ini" lama hanya berlaku pada hari yang sama.
      'hariIni' => $hasil['hariIni'] ?? (($terakhir['tanggal'] ?? null) === $tanggal ? ($terakhir['hariIni'] ?? null) : null),
      'online' => $hasil['online'],
    ];

    if ($hasil !== ['total' => null, 'hariIni' => null, 'online' => null]) {
      // Disimpan juga online + waktunya supaya tersimpan() bisa langsung menampilkannya pada halaman berikutnya.
      $baru = ['total' => $hasil['total'], 'hariIni' => $hasil['hariIni'], 'tanggal' => $tanggal,
        'online' => $hasil['online'] ?? $terakhir['online'] ?? null,
        'onlinePada' => $hasil['online'] !== null ? $hariIni->getTimestamp() : ($terakhir['onlinePada'] ?? null)];
      rescue(fn () => $cache->forever(self::TERAKHIR, $baru), report: false);
    }

    return $hasil;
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
