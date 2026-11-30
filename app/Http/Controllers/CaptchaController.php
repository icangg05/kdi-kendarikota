<?php

namespace App\Http\Controllers;

use App\Support\Captcha;
use Illuminate\Http\Response;

/** GET /captcha/{jenis}: gambar kode captcha dari session; tidak di-cache. */
class CaptchaController extends Controller
{
  public function __invoke(string $jenis): Response
  {
    $png = Captcha::png(Captcha::kode(Captcha::JENIS[$jenis]));

    return response($png, 200, [
      'Content-Type'  => 'image/png',
      'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
      'Pragma'        => 'no-cache',
      'X-Robots-Tag'  => 'noindex',
    ]);
  }
}
