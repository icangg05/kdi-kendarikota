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
    $this->assertTrue($ringkasan['tampilKontingenLain'], 'tanpa pengaturan tersimpan, kab/kota lain tampil');
  }

  public function test_ringkasan_mengikuti_pengaturan(): void
  {
    $klasemen = Porprov::beriPeringkat([
      $this->kontingen('Kab. Muna', 4, 0, 0),
      $this->kontingen('Kota Kendari', 2, 0, 0),
    ]);

    $ringkasan = Porprov::susunRingkasan(
      $klasemen,
      ['porprov_status' => 'akhir', 'porprov_tampil_beranda' => '0', 'porprov_tampil_kontingen_lain' => '0'],
      null,
    );

    $this->assertTrue($ringkasan['sudahDimulai']);
    $this->assertSame(2, $ringkasan['kendari']['peringkat']);
    $this->assertSame(2, $ringkasan['jumlahKontingen']);
    $this->assertSame('Klasemen Akhir', $ringkasan['statusLabel']);
    $this->assertFalse($ringkasan['tampilBeranda']);
    $this->assertFalse($ringkasan['tampilKontingenLain']);
  }

  public function test_waktu_diperbarui_dalam_wita(): void
  {
    $utc = Carbon::parse('2026-12-08 11:30:00', 'UTC');

    $this->assertSame('8 Desember 2026, 19.30 WITA', Porprov::formatWaktu($utc));
    $this->assertNull(Porprov::formatWaktu(null));
  }

  /** Nama cabor yang diketik bebas di jadwal dicocokkan ke cabor rekap medali (jendela medali per cabor). */
  public function test_cocokkan_cabor_jadwal_ke_cabor_rekap(): void
  {
    $rekap = [
      'Menembak', 'E-Sport', 'Softball', 'Dayung', 'Akuatik', 'Selam', 'Karate', 'Pencak Silat', 'Gulat', 'Sambo', 'Futsal',
      'Kempo', 'Bola Tangan', 'Taekwondo', 'Muay Thai', 'Angkat Besi', 'Kick Boxing', 'Tinju', 'Tarung Derajat', 'Wushu',
      'Hapkido', 'Binaraga', 'Balap Motor', 'Panahan', 'Balap Sepeda', 'Tenis Lapangan', 'Sepak Takraw', 'IBCA-MMA', 'Billiard',
      'Bola Basket', 'Bulu Tangkis', 'Berkuda', 'Bridge', 'Tenis Meja', 'Bola Voli', 'Atletik', 'Petanque', 'Gateball',
      'Sepatu Roda', 'Catur', 'Sepak Bola', 'Golf', 'Angkat Berat', 'Panjat Tebing', 'Mini Football', 'Pentatlon (eksebisi)',
    ];

    $kasus = [
      // Sama persis, beda huruf besar/spasi/tanda baca.
      'Gulat' => 'Gulat', 'KARATE' => 'Karate', 'Muaythai' => 'Muay Thai', 'Bulutangkis' => 'Bulu Tangkis',
      'Pencaksilat' => 'Pencak Silat', 'Minifootball' => 'Mini Football', 'IBCA MMA' => 'IBCA-MMA', 'Pentatlon' => 'Pentatlon (eksebisi)',
      // Nama lain / isi dalam kurung.
      'Tinju (Boxing)' => 'Tinju', 'Boxing' => 'Tinju', 'MMA' => 'IBCA-MMA', 'Badminton' => 'Bulu Tangkis', 'Renang' => 'Akuatik',
      'Voli' => 'Bola Voli', 'Sepeda' => 'Balap Sepeda', 'Mini Soccer' => 'Mini Football', 'Tarung Drajat' => 'Tarung Derajat',
      'Angkat Berat (Powerlifting)' => 'Angkat Berat',
      // Nama cabor diikuti nomor/kelas.
      'Karate Kumite Perorangan Putra' => 'Karate', 'Gulat Gaya Bebas' => 'Gulat', 'Bola Voli Pasir' => 'Bola Voli',
      'Bola Basket 3x3' => 'Bola Basket', 'Wushu Sanda' => 'Wushu', 'Balap Sepeda MTB' => 'Balap Sepeda',
      'E-Sports Mobile Legends' => 'E-Sport',
      // Salah ketik kecil.
      'Taekwondoo' => 'Taekwondo', 'Gatebal' => 'Gateball',
      // Nama yang mirip tidak tertukar.
      'Kick Boxing' => 'Kick Boxing', 'Kickboxing' => 'Kick Boxing', 'Angkat Besi' => 'Angkat Besi', 'Angkat Berat' => 'Angkat Berat',
      'Tenis Meja Ganda Putra' => 'Tenis Meja', 'Tenis' => 'Tenis Lapangan', 'Sepak Bola' => 'Sepak Bola', 'Sepak Takraw' => 'Sepak Takraw',
      'Balap Motor' => 'Balap Motor', 'Futsal' => 'Futsal',
      // Bukan cabor.
      'Upacara Pembukaan' => null, 'Lari Santai' => null,
    ];

    foreach ($kasus as $jadwal => $harap) {
      $this->assertSame($harap, Porprov::cocokkanCabor($jadwal, $rekap), "cabor jadwal [$jadwal]");
    }
  }
}
