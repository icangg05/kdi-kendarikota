<?php

namespace Tests\Unit;

use App\Support\CuacaBmkg;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CuacaBmkgTest extends TestCase
{
  /** Respons BMKG tiruan: per 3 jam mulai $mulai (waktu lokal WITA), $jumlah entri. */
  private function respons(string $mulai = '2026-11-25 07:00:00', int $jumlah = 12, int $kode = 2): array
  {
    $waktu = Carbon::parse($mulai, 'Asia/Makassar');
    $entri = [];
    for ($i = 0; $i < $jumlah; $i++) {
      $lokal = $waktu->copy()->addHours($i * 3);
      $entri[] = [
        'local_datetime' => $lokal->format('Y-m-d H:i:s'),
        't' => 30 - $i,
        'weather' => $kode,
        'weather_desc' => 'Cerah Berawan',
        'hu' => 60,
        'ws' => 6.7,
        'analysis_date' => '2026-11-25T00:00:00',
      ];
    }

    return ['data' => [[
      'lokasi' => ['desa' => 'Pondambea', 'kecamatan' => 'Kadia'],
      'cuaca' => [array_slice($entri, 0, 5), array_slice($entri, 5)],
    ]]];
  }

  protected function setUp(): void
  {
    parent::setUp();
    Cache::flush();
  }

  public function test_memilih_entri_terdekat_dan_delapan_prakiraan(): void
  {
    Http::fake(['api.bmkg.go.id/*' => Http::response($this->respons())]);

    $hasil = CuacaBmkg::ringkas(Carbon::parse('2026-11-25 11:20:00', 'Asia/Makassar'));

    $this->assertTrue($hasil['tersedia']);
    $this->assertSame('Pondambea, Kadia', $hasil['lokasi']);
    $this->assertSame('10.00', $hasil['sekarang']['jam']); // 10.00 lebih dekat ke 11.20 daripada 13.00
    $this->assertSame(['13.00', '16.00'], array_column(array_slice($hasil['prakiraan'], 0, 2), 'jam'));
    $this->assertCount(8, $hasil['prakiraan']);
    $this->assertSame(7, $hasil['sekarang']['angin']);
    $this->assertSame('25 Nov 2026, 08.00 WITA', $hasil['diperbarui']); // analysis_date UTC → WITA
    $this->assertStringContainsString('<path', $hasil['sekarang']['svg']);
  }

  public function test_ikon_siang_dan_malam(): void
  {
    $this->assertSame('cloud-sun', CuacaBmkg::ikon(2));
    $this->assertSame('cloud-moon', CuacaBmkg::ikon(2, malam: true));
    $this->assertSame('moon', CuacaBmkg::ikon(0, malam: true));
    $this->assertSame('cloud-rain', CuacaBmkg::ikon(61));
    $this->assertSame('cloud-lightning', CuacaBmkg::ikon(95));
    $this->assertSame('cloud-fog', CuacaBmkg::ikon(45));
  }

  public function test_hasil_disimpan_di_cache(): void
  {
    Http::fake(['api.bmkg.go.id/*' => Http::response($this->respons())]);
    $kini = Carbon::parse('2026-11-25 11:20:00', 'Asia/Makassar');

    CuacaBmkg::ringkas($kini);
    CuacaBmkg::ringkas($kini);

    Http::assertSentCount(1);
  }

  public function test_bmkg_gagal_memakai_cadangan_lalu_tidak_tersedia_bila_basi(): void
  {
    // Pernah berhasil: cadangan tersimpan.
    Http::fake(['api.bmkg.go.id/*' => Http::response($this->respons())]);
    CuacaBmkg::ringkas(Carbon::parse('2026-11-25 11:20:00', 'Asia/Makassar'));
    Cache::forget('cuaca_kendari');

    // BMKG gagal: cadangan dipakai selama masih relevan.
    Http::fake(['api.bmkg.go.id/*' => Http::response('galat', 500)]);
    $this->assertTrue(CuacaBmkg::ringkas(Carbon::parse('2026-11-25 14:00:00', 'Asia/Makassar'))['tersedia']);

    // Cadangan sudah lewat jauh (lebih dari 3 jam dari entri terakhir): tidak ditampilkan.
    $this->assertFalse(CuacaBmkg::ringkas(Carbon::parse('2026-11-28 12:00:00', 'Asia/Makassar'))['tersedia']);
  }

  public function test_belum_pernah_berhasil_tidak_tersedia(): void
  {
    Http::fake(['api.bmkg.go.id/*' => Http::response('galat', 500)]);

    $this->assertSame(['tersedia' => false], CuacaBmkg::ringkas());
  }
}
