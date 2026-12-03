<?php

namespace App\Http\Middleware;

use App\Admin\Panel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pintu halaman panel admin: `panel:{kunci}` (admin|ppid|ipkd|porprov). Tamu diarahkan ke login panel itu. Pengguna
 * yang perannya tidak boleh masuk panel ini dan membuka halamannya (GET) diarahkan ke dasbor panelnya sendiri (mis.
 * petugas Porprov membuka /admin mendarat di /admin-porprov); kiriman (POST dll.) dan peran tanpa panel mendapat 403. Komponen admin memeriksa ulang di setiap request
 * Livewire (App\Livewire\Admin\Komponen::booted), termasuk batas peran per halaman.
 */
class PanelAdmin
{
  public function handle(Request $request, Closure $next, string $kunci): Response
  {
    $panel = Panel::dari($kunci);
    app()->instance(Panel::class, $panel);

    if (! Auth::check()) {
      return redirect()->guest($panel->rute('login'));
    }

    if (! $panel->bolehMasuk(Auth::user())) {
      $tujuan = $request->isMethodSafe() ? Panel::arahkanKePanelSendiri(Auth::user()) : null;
      abort_unless($tujuan, 403);

      return redirect($tujuan);
    }

    return $next($request);
  }
}
