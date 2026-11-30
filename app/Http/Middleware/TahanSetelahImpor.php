<?php

namespace App\Http\Middleware;

use App\Support\PenandaImpor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setelah impor database di panel admin dan sebelum migrasi dijalankan, semua halaman diarahkan ke /impor-berhasil:
 * struktur database belum cocok dengan kode, jadi halaman lain akan galat. Hanya memeriksa berkas penanda, tanpa kueri.
 */
class TahanSetelahImpor
{
  public function handle(Request $request, Closure $next): Response
  {
    if (PenandaImpor::ada() && ! $request->routeIs('impor-berhasil')) {
      return redirect()->route('impor-berhasil')->header('Cache-Control', 'no-store');
    }

    return $next($request);
  }
}
