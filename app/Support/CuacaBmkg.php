<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Cuaca Kota Kendari dari API publik BMKG (prakiraan per 3 jam, 3 hari), untuk kartu "Waktu & cuaca" di hero
 * beranda (lewat /cuaca-kendari, App\Http\Controllers\CuacaController).
 *
 * Titik: Kel. Pondambea, Kec. Kadia (lokasi Balai Kota). Ganti WILAYAH dengan kode adm4 (Kepmendagri) kelurahan lain
 * bila perlu; cek dulu di https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=KODE.
 * BMKG membatasi 60 permintaan/menit per IP dan mewajibkan atribusi "Sumber: BMKG", jadi data disimpan di cache
 * 30 menit; bila BMKG gagal dihubungi, dipakai salinan terakhir yang berhasil (selama masih relevan).
 */
final class CuacaBmkg
{
  public const WILAYAH = '74.71.08.1003';

  public const SUMBER = 'https://api.bmkg.go.id/publik/prakiraan-cuaca';

  private const KUNCI = 'cuaca_kendari';

  private const CADANGAN = 'cuaca_kendari_cadangan';

  /** Jumlah prakiraan sesudah "sekarang" (per 3 jam, ±24 jam). */
  private const JUMLAH_PRAKIRAAN = 8;

  /** Entri terdekat lebih jauh dari ini dari jam sekarang = data basi, tidak ditampilkan. */
  private const BATAS_BASI_JAM = 3;

  /**
   * @return array{tersedia: bool, lokasi?: string, diperbarui?: ?string, sekarang?: array, prakiraan?: list<array>}
   */
  public static function ringkas(?CarbonInterface $kini = null): array
  {
    $kini = Carbon::instance($kini ?? now())->setTimezone(Porprov::TZ);
    $mentah = self::ambil();

    return $mentah ? self::susun($mentah, $kini) : ['tersedia' => false];
  }

  /** Respons mentah BMKG (cache 30 menit, cadangan bila gagal). Null bila belum pernah berhasil. */
  public static function ambil(): ?array
  {
    return Cache::get(self::KUNCI) ?? rescue(function () {
      $data = Http::timeout(5)->acceptJson()
        ->get(self::SUMBER, ['adm4' => self::WILAYAH])
        ->throw()
        ->json();

      if (empty($data['data'][0]['cuaca'])) {
        throw new \RuntimeException('Respons BMKG tanpa data cuaca');
      }

      Cache::put(self::KUNCI, $data, now()->addMinutes(30));
      Cache::forever(self::CADANGAN, $data);

      return $data;
    }, fn () => Cache::get(self::CADANGAN), report: false);
  }

  /** Pilih entri terdekat dari $kini dan prakiraan sesudahnya. */
  public static function susun(array $mentah, CarbonInterface $kini): array
  {
    $lokasi = $mentah['data'][0]['lokasi'] ?? $mentah['lokasi'] ?? [];

    $entri = collect($mentah['data'][0]['cuaca'] ?? [])
      ->flatten(1)
      ->filter(fn ($e) => is_array($e) && isset($e['local_datetime'], $e['t']))
      ->map(fn (array $e) => [...$e, '_waktu' => Carbon::parse($e['local_datetime'], Porprov::TZ)])
      ->sortBy(fn (array $e) => $e['_waktu']->getTimestamp())
      ->values();

    if ($entri->isEmpty()) {
      return ['tersedia' => false];
    }

    $indeks = $entri->keys()->sortBy(fn (int $i) => abs($entri[$i]['_waktu']->diffInMinutes($kini, false)))->first();
    $terdekat = $entri[$indeks];

    if (abs($terdekat['_waktu']->diffInMinutes($kini, false)) > self::BATAS_BASI_JAM * 60) {
      return ['tersedia' => false];
    }

    $analisis = $terdekat['analysis_date'] ?? null;

    return [
      'tersedia' => true,
      'lokasi' => trim(($lokasi['desa'] ?? 'Pondambea') . ', ' . ($lokasi['kecamatan'] ?? 'Kadia'), ', '),
      // analysis_date BMKG dalam UTC.
      'diperbarui' => $analisis
        ? Carbon::parse($analisis, 'UTC')->setTimezone(Porprov::TZ)->locale('id')->translatedFormat('j M Y, H.i') . ' WITA'
        : null,
      'sekarang' => self::bentuk($terdekat),
      'prakiraan' => $entri->slice($indeks + 1, self::JUMLAH_PRAKIRAAN)->map(fn ($e) => self::bentuk($e))->values()->all(),
    ];
  }

  /** Nama ikon lucide dari kode cuaca BMKG; malam (18.00–05.59) memakai bulan untuk cerah/cerah berawan. */
  public static function ikon(int $kode, bool $malam = false): string
  {
    return match (true) {
      $kode <= 1 => $malam ? 'moon' : 'sun',
      $kode === 2 => $malam ? 'cloud-moon' : 'cloud-sun',
      $kode <= 4 => 'cloud',
      in_array($kode, [5, 10, 45], true) => 'cloud-fog',
      $kode >= 60 && $kode <= 80 => 'cloud-rain',
      in_array($kode, [95, 97], true) => 'cloud-lightning',
      default => 'cloud',
    };
  }

  private static function bentuk(array $e): array
  {
    /** @var Carbon $waktu */
    $waktu = $e['_waktu'];
    $malam = $waktu->hour < 6 || $waktu->hour >= 18;
    $ikon = self::ikon((int) ($e['weather'] ?? 3), $malam);

    return [
      'jam' => $waktu->format('H.i'),
      'hari' => $waktu->isToday() ? null : $waktu->locale('id')->translatedFormat('D'),
      'suhu' => (int) round((float) $e['t']),
      'kondisi' => (string) ($e['weather_desc'] ?? ''),
      'kelembapan' => isset($e['hu']) ? (int) $e['hu'] : null,
      'angin' => isset($e['ws']) ? (int) round((float) $e['ws']) : null,
      'ikon' => $ikon,
      'svg' => Ikon::svg($ikon),
    ];
  }
}
