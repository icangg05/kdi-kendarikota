<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CadanganDatabase;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh cadangan database (POST /admin/cadangan-database/unduh, khusus admin Diskominfo lewat middleware panel:admin).
 * Dialirkan langsung ke browser sebagai .sql.gz tanpa disimpan di server; halaman: App\Livewire\Admin\Portal\Cadangan.
 */
class CadanganController extends Controller
{
  public function __invoke(): StreamedResponse
  {
    $layanan = new CadanganDatabase();

    return response()->streamDownload(function () use ($layanan) {
      set_time_limit(0);
      $layanan->keluarkan();
    }, $layanan->namaBerkas(), [
      'Content-Type' => 'application/gzip',
      'Cache-Control' => 'no-store',
      'X-Accel-Buffering' => 'no',
    ]);
  }
}
