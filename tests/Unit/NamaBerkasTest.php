<?php

namespace Tests\Unit;

use App\Support\NamaBerkas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NamaBerkasTest extends TestCase
{
  protected function setUp(): void
  {
    parent::setUp();
    Carbon::setTestNow(Carbon::createFromTimestamp(1764400000));
  }

  public function test_nama_asli_ditambah_unix_timestamp(): void
  {
    $this->assertSame('Laporan Keuangan 2025_1764400000.pdf', NamaBerkas::dariAsli('Laporan Keuangan 2025.PDF', 'PDF'));
    $this->assertSame('Foto Kegiatan_1764400000.webp', NamaBerkas::dariAsli('Foto Kegiatan.jpg', 'webp'));
  }

  public function test_nama_dirapikan_dan_aman(): void
  {
    $this->assertSame('passwd_1764400000.txt', NamaBerkas::dariAsli('../../etc/passwd', 'txt'));
    $this->assertSame('htaccess_1764400000', NamaBerkas::dariAsli('.htaccess.', null));
    $this->assertSame('Surat Keputusan_1764400000.pdf', NamaBerkas::dariAsli('Surat  <Keputusan>?.pdf', 'pdf'));
    $this->assertSame('berkas_1764400000.pdf', NamaBerkas::dariAsli('???.pdf', 'pdf'));
  }

  public function test_nama_sama_pada_detik_yang_sama_tidak_menimpa(): void
  {
    Storage::fake('public');
    $disk = Storage::disk('public');

    foreach (['1764400000', '1764400001', '1764400002'] as $harap) {
      $nama = NamaBerkas::dariAsli('dokumen.pdf', 'pdf', $disk, 'uji');
      $this->assertSame("dokumen_{$harap}.pdf", $nama);
      $disk->put("uji/{$nama}", 'x');
    }
  }
}
