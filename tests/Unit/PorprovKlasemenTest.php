<?php

namespace Tests\Unit;

use App\Support\Porprov;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class PorprovKlasemenTest extends TestCase
{
  private function kontingen(string $nama, int $emas, int $perak, int $perunggu, ?string $slug = null): array
  {
    static $id = 0;

    return [
      'id'       => ++$id,
      'nama'     => $nama,
      'slug'     => $slug ?? str($nama)->slug()->toString(),
      'emas'     => $emas,
      'perak'    => $perak,
      'perunggu' => $perunggu,
    ];
  }

  public function test_urut_emas_lalu_perak_lalu_perunggu(): void
  {
    $klasemen = Porprov::beriPeringkat([
      $this->kontingen('Kab. Muna', 0, 9, 9),
      $this->kontingen('Kab. Konawe', 1, 1, 9),
      $this->kontingen('Kota Baubau', 1, 2, 0),
      $this->kontingen('Kab. Kolaka', 1, 2, 1),
    ]);

    $this->assertSame(
      ['Kab. Kolaka', 'Kota Baubau', 'Kab. Konawe', 'Kab. Muna'],
      $klasemen->pluck('nama')->all(),
    );
    $this->assertSame([1, 2, 3, 4], $klasemen->pluck('peringkat')->all());
  }

  public function test_perolehan_sama_berbagi_peringkat_dan_diurut_nama(): void
  {
    $klasemen = Porprov::beriPeringkat([
      $this->kontingen('Kota Kendari', 3, 1, 0),
      $this->kontingen('Kab. Wakatobi', 2, 5, 0),
      $this->kontingen('Kab. Buton', 2, 5, 0),
      $this->kontingen('Kab. Muna', 1, 0, 0),
    ]);

    $this->assertSame(
      ['Kota Kendari', 'Kab. Buton', 'Kab. Wakatobi', 'Kab. Muna'],
      $klasemen->pluck('nama')->all(),
    );
    $this->assertSame([1, 2, 2, 4], $klasemen->pluck('peringkat')->all());
  }

  public function test_total_dan_penanda_kendari(): void
  {
    $kendari = Porprov::beriPeringkat([
      $this->kontingen('Kota Kendari', 3, 2, 1),
      $this->kontingen('Kab. Muna', 1, 0, 0),
    ])->firstWhere('is_kendari', true);

    $this->assertSame(Porprov::SLUG_KENDARI, $kendari['slug']);
    $this->assertSame(6, $kendari['total']);
  }

  public function test_sebelum_ada_medali_peringkat_kosong(): void
  {
    $klasemen = Porprov::beriPeringkat([
      $this->kontingen('Kota Kendari', 0, 0, 0),
      $this->kontingen('Kab. Muna', 0, 0, 0),
    ]);

    $this->assertSame([null, null], $klasemen->pluck('peringkat')->all());

    $ringkasan = Porprov::susunRingkasan($klasemen, [], null);

    $this->assertFalse($ringkasan['sudahDimulai']);
    $this->assertNull($ringkasan['diperbarui']);
    $this->assertSame('Klasemen Sementara', $ringkasan['statusLabel']);
    $this->assertTrue($ringkasan['tampilBeranda']);
  }

  public function test_ringkasan_mengikuti_pengaturan(): void
  {
    $klasemen = Porprov::beriPeringkat([
      $this->kontingen('Kab. Muna', 4, 0, 0),
      $this->kontingen('Kota Kendari', 2, 0, 0),
    ]);

    $ringkasan = Porprov::susunRingkasan(
      $klasemen,
      ['porprov_status' => 'akhir', 'porprov_tampil_beranda' => '0'],
      null,
    );

    $this->assertTrue($ringkasan['sudahDimulai']);
    $this->assertSame(2, $ringkasan['kendari']['peringkat']);
    $this->assertSame(2, $ringkasan['jumlahKontingen']);
    $this->assertSame('Klasemen Akhir', $ringkasan['statusLabel']);
    $this->assertFalse($ringkasan['tampilBeranda']);
  }

  public function test_waktu_diperbarui_dalam_wita(): void
  {
    $utc = Carbon::parse('2026-12-08 11:30:00', 'UTC');

    $this->assertSame('8 Desember 2026, 19.30 WITA', Porprov::formatWaktu($utc));
    $this->assertNull(Porprov::formatWaktu(null));
  }
}
