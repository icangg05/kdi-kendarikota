<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Batas percobaan dua lapis: per sesi (ketat) + per IP (longgar).
 * Lapis IP sengaja longgar: bila server di belakang proxy tanpa TrustProxies,
 * semua pengunjung tampak ber-IP sama dan batas ketat per IP akan memblokir semua orang.
 */
trait WithBatasPercobaan
{
  /** @return int|null detik tunggu bila batas terlampaui, null bila boleh lanjut (dan percobaan dicatat). */
  protected function lewatiBatas(string $nama, int $perSesi, int $perIp, int $detik): ?int
  {
    $kunci = [
      "$nama:sesi:" . session()->getId() => $perSesi,
      "$nama:ip:" . request()->ip()      => $perIp,
    ];

    foreach ($kunci as $k => $maks) {
      if (RateLimiter::tooManyAttempts($k, $maks)) {
        return max(1, RateLimiter::availableIn($k));
      }
    }

    foreach (array_keys($kunci) as $k) {
      RateLimiter::hit($k, $detik);
    }

    return null;
  }
}
