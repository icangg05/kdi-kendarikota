<?php

namespace App\Http\Middleware;

use App\Admin\Panel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pintu halaman panel admin: `panel:{kunci}` (admin|ppid|ipkd|porprov). Tamu diarahkan ke login panel itu, pengguna
 * yang perannya tidak boleh masuk panel ini mendapat 403. Komponen admin memeriksa ulang di setiap request Livewire
 * (App\Livewire\Admin\Komponen::booted), termasuk batas peran per halaman.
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

    abort_unless($panel->bolehMasuk(Auth::user()), 403);

    return $next($request);
  }
}
