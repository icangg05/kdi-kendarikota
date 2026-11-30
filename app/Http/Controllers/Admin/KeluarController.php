<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Panel;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Keluar dari panel admin (POST /{panel}/logout), lalu kembali ke halaman login panel itu. */
class KeluarController extends Controller
{
  public function __invoke(Request $request, string $panel): RedirectResponse
  {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect(Panel::dari($panel)->rute('login'));
  }
}
