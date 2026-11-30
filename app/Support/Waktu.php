<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Waktu relatif berbahasa Indonesia untuk tampilan publik (zona WITA). */
final class Waktu
{
  public const TZ = 'Asia/Makassar';

  /**
   * Selisih per tanggal terhadap hari ini: "Hari ini", "Besok", "Kemarin", "3 hari lagi", "1 tahun yang lalu".
   * Jam diabaikan (agenda hanya bertanggal; pengumuman dibaca per hari), jadi tidak muncul "5 jam yang lalu" untuk agenda.
   */
  public static function relatif(mixed $tanggal): ?string
  {
    if (blank($tanggal)) {
      return null;
    }

    $hari = Carbon::parse(Carbon::parse($tanggal)->toDateString(), self::TZ)->locale('id');
    $hariIni = now(self::TZ)->startOfDay()->locale('id');
    $selisih = (int) round($hariIni->diffInDays($hari, false));

    return match ($selisih) {
      0       => 'Hari ini',
      1       => 'Besok',
      -1      => 'Kemarin',
      default => $hari->diffForHumans($hariIni, CarbonInterface::DIFF_ABSOLUTE, false, 1) . ($selisih > 0 ? ' lagi' : ' yang lalu'),
    };
  }

  /** Tanggal lengkap untuk title/tooltip, mis. "Jumat, 17 Januari 2025". */
  public static function lengkap(mixed $tanggal, bool $hari = true): ?string
  {
    return blank($tanggal) ? null : Carbon::parse($tanggal)->locale('id')->translatedFormat($hari ? 'l, j F Y' : 'j F Y');
  }
}
