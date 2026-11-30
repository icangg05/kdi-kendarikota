<?php

namespace App\Http\Controllers;

use App\Support\CuacaBmkg;
use Illuminate\Http\JsonResponse;

/**
 * GET /cuaca-kendari: cuaca Kota Kendari (BMKG) untuk kartu "Waktu & cuaca" di hero beranda (Alpine "cuacaKendari").
 * Data disimpan di cache server (App\Support\CuacaBmkg); browser boleh menyimpannya 10 menit.
 */
class CuacaController extends Controller
{
  public function __invoke(): JsonResponse
  {
    return response()
      ->json(CuacaBmkg::ringkas())
      ->header('Cache-Control', 'public, max-age=600');
  }
}
