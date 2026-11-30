<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DATA CONTOH Porprov XV Sultra 2026 untuk pratinjau tampilan (BUKAN data resmi).
 * Menyimulasikan kondisi hari ke-3: Selasa, 8 Desember 2026 pukul 19.30 WITA.
 *
 *   php artisan db:seed --class=PorprovDummySeeder
 *
 * Mengosongkan lagi (kembali ke kondisi sebelum event):
 *   php artisan tinker --execute='App\Models\PorprovKontingen::query()->update(["emas"=>0,"perak"=>0,"perunggu"=>0,"updated_at"=>null]); App\Models\PorprovJadwal::truncate();'
 *
 * Menolak berjalan di production agar tidak menimpa data asli.
 */
class PorprovDummySeeder extends Seeder
{
  private const DIPERBARUI = '2026-12-08 19:30:00';

  /** slug => [emas, perak, perunggu]. Buton Utara & Konawe Kepulauan sengaja seri (berbagi peringkat). */
  private const MEDALI = [
    'kab-konawe-selatan'    => [17, 15, 19],
    'kab-kolaka'            => [15, 14, 16],
    'kota-kendari'          => [14, 19, 22], // tuan rumah di peringkat 3: total medali terbanyak (55), kalah jumlah emas
    'kota-baubau'           => [12, 14, 13],
    'kab-konawe'            => [10, 9, 14],
    'kab-muna'              => [8, 10, 11],
    'kab-kolaka-utara'      => [7, 6, 10],
    'kab-bombana'           => [6, 7, 8],
    'kab-konawe-utara'      => [5, 5, 7],
    'kab-buton'             => [4, 5, 8],
    'kab-kolaka-timur'      => [3, 5, 6],
    'kab-wakatobi'          => [3, 2, 5],
    'kab-muna-barat'        => [2, 4, 5],
    'kab-buton-tengah'      => [2, 3, 4],
    'kab-buton-utara'       => [1, 2, 4],
    'kab-konawe-kepulauan'  => [1, 2, 4],
    'kab-buton-selatan'     => [0, 2, 3],
  ];

  public function run(): void
  {
    if (app()->isProduction()) {
      $this->command?->error('PorprovDummySeeder berisi data contoh dan tidak boleh dijalankan di production.');
      return;
    }

    $stadion = 'Stadion Lakidende';
    $gor     = 'GOR Kota Kendari';
    $kolam   = 'Kolam Renang Bumi Praja Anduonohu';
    $serba   = 'Gedung Serbaguna Kota Kendari';
    $mtq     = 'Kompleks Eks MTQ Kendari';

    // [tanggal, waktu, cabor, nomor, atlet, lawan, venue, hasil, medali]
    $jadwal = [
      // Hari 1 — Minggu, 6 Desember
      ['2026-12-06', '08:00', 'Atletik', 'Lari 100 m Putra - Final', 'Muh. Rizky Ramadhan', null, $stadion, 'Juara 1 (10,71 detik)', 'emas'],
      ['2026-12-06', '09:30', 'Renang', '100 m Gaya Bebas Putri - Final', 'Wa Ode Nur Aisyah', null, $kolam, 'Juara 2 (1:01,48)', 'perak'],
      ['2026-12-06', '10:00', 'Pencak Silat', 'Tanding Kelas C Putra - Penyisihan', 'Andi Muh. Fajar', 'Kab. Muna', $gor, 'Menang 3-0', null],
      ['2026-12-06', '13:00', 'Karate', 'Kumite -60 kg Putra - Final', 'La Ode Ilham Saputra', 'Kab. Konawe Selatan', $gor, 'Menang 5-2', 'emas'],
      ['2026-12-06', '14:00', 'Catur', 'Catur Cepat Perorangan Putri', 'Sitti Rahmawati', null, $serba, 'Juara 3 (5,5 poin)', 'perunggu'],
      ['2026-12-06', '15:30', 'Sepak Bola', 'Putra - Grup A', 'Tim Sepak Bola Kota Kendari', 'Kota Baubau', $stadion, 'Menang 2-1', null],
      ['2026-12-06', '16:00', 'Bulu Tangkis', 'Beregu Putra - Perempat Final', 'Tim Bulu Tangkis Kota Kendari', 'Kab. Kolaka', $serba, 'Menang 3-1', null],

      // Hari 2 — Senin, 7 Desember
      ['2026-12-07', '08:00', 'Atletik', 'Lompat Jauh Putri - Final', 'Nurul Hidayah', null, $stadion, 'Juara 1 (5,82 m)', 'emas'],
      ['2026-12-07', '08:30', 'Panahan', 'Recurve 70 m Putra', 'Fikri Haikal', null, 'Lapangan Panahan Anduonohu', 'Juara 2 (648 poin)', 'perak'],
      ['2026-12-07', '09:30', 'Renang', '200 m Gaya Dada Putra - Final', 'Dimas Arya Pratama', null, $kolam, 'Juara 1 (2:24,15)', 'emas'],
      ['2026-12-07', '10:00', 'Taekwondo', 'Kyorugi -53 kg Putri - Semifinal', 'Putri Ayu Lestari', 'Kab. Kolaka', $gor, 'Kalah 8-12', 'perunggu'],
      ['2026-12-07', '13:00', 'Tenis Meja', 'Tunggal Putra - Final', 'Asrul Sani', 'Kab. Konawe', $serba, 'Kalah 2-3', 'perak'],
      ['2026-12-07', '14:00', 'Pencak Silat', 'Tanding Kelas C Putra - Semifinal', 'Andi Muh. Fajar', 'Kab. Kolaka Utara', $gor, 'Menang 2-1', null],
      ['2026-12-07', '15:00', 'Bola Voli', 'Putri - Grup B', 'Tim Bola Voli Putri Kota Kendari', 'Kab. Bombana', $mtq, 'Menang 3-0', null],
      ['2026-12-07', '16:00', 'Bulu Tangkis', 'Beregu Putra - Semifinal', 'Tim Bulu Tangkis Kota Kendari', 'Kab. Konawe Selatan', $serba, 'Kalah 1-3', 'perunggu'],
      ['2026-12-07', '19:30', 'Tinju', 'Kelas 60 kg Putra - Final', 'Rahmat Hidayat', 'Kota Baubau', $gor, 'Menang angka 3-0', 'emas'],

      // Hari 3 — Selasa, 8 Desember (sampai 19.30 sudah ada hasil)
      ['2026-12-08', '08:00', 'Atletik', 'Lari 400 m Putri - Final', 'Dewi Kartika Sari', null, $stadion, 'Juara 3 (58,90 detik)', 'perunggu'],
      ['2026-12-08', '09:00', 'Angkat Besi', 'Kelas 73 kg Putra', 'Muhammad Yusuf', null, $serba, 'Juara 1 (total 290 kg)', 'emas'],
      ['2026-12-08', '10:00', 'Pencak Silat', 'Tanding Kelas C Putra - Final', 'Andi Muh. Fajar', 'Kab. Konawe', $gor, 'Menang 3-0', 'emas'],
      ['2026-12-08', '13:30', 'Sepak Bola', 'Putra - Grup A', 'Tim Sepak Bola Kota Kendari', 'Kab. Konawe Utara', $stadion, 'Imbang 1-1', null],
      ['2026-12-08', '15:00', 'Wushu', 'Sanda 56 kg Putra - Perempat Final', 'La Ode Ahmad Syukur', 'Kab. Muna Barat', $gor, 'Menang 2-0', null],
      ['2026-12-08', '20:00', 'Bola Basket', 'Putra - Grup A', 'Tim Bola Basket Putra Kota Kendari', 'Kota Baubau', $mtq, null, null],

      // Hari 4 — Rabu, 9 Desember
      ['2026-12-09', '08:00', 'Atletik', 'Lari 1.500 m Putra - Final', 'Sahrul Gunawan', null, $stadion, null, null],
      ['2026-12-09', '09:00', 'Renang', 'Estafet 4x100 m Gaya Ganti Putri - Final', 'Tim Renang Putri Kota Kendari', null, $kolam, null, null],
      ['2026-12-09', '10:00', 'Wushu', 'Sanda 56 kg Putra - Semifinal', 'La Ode Ahmad Syukur', 'Kab. Kolaka Timur', $gor, null, null],
      ['2026-12-09', '14:00', 'Bola Voli', 'Putri - Semifinal', 'Tim Bola Voli Putri Kota Kendari', 'Kab. Konawe Selatan', $mtq, null, null],
      ['2026-12-09', '15:30', 'Sepak Takraw', 'Regu Putra - Grup', 'Tim Sepak Takraw Kota Kendari', 'Kab. Wakatobi', $mtq, null, null],

      // Hari 5 — Kamis, 10 Desember
      ['2026-12-10', '08:00', 'Dayung', 'Kano K-1 500 m Putra - Final', 'Ilham Maulana', null, 'Teluk Kendari', null, null],
      ['2026-12-10', '09:00', 'Panjat Tebing', 'Speed Putri - Final', 'Nadia Safitri', null, $mtq, null, null],
      ['2026-12-10', '13:00', 'Karate', 'Kata Perorangan Putri - Final', 'Aulia Rahma', null, $gor, null, null],
      ['2026-12-10', '16:00', 'Sepak Bola', 'Putra - Semifinal', 'Tim Sepak Bola Kota Kendari', 'Kab. Kolaka', $stadion, null, null],

      // Hari 6–7 — Jumat & Sabtu, 11–12 Desember (lawan final belum ditentukan)
      ['2026-12-11', '09:00', 'Muaythai', 'Kelas 57 kg Putra - Final', 'Arya Saputra', 'Kab. Buton', $gor, null, null],
      ['2026-12-11', '15:00', 'Bola Voli', 'Putri - Final', 'Tim Bola Voli Putri Kota Kendari', null, $mtq, null, null],
      ['2026-12-12', '15:30', 'Sepak Bola', 'Putra - Final', 'Tim Sepak Bola Kota Kendari', null, $stadion, null, null],
    ];

    DB::transaction(function () use ($jadwal) {
      foreach (self::MEDALI as $slug => [$emas, $perak, $perunggu]) {
        PorprovKontingen::where('slug', $slug)->update([
          'emas'       => $emas,
          'perak'      => $perak,
          'perunggu'   => $perunggu,
          'updated_at' => self::DIPERBARUI,
        ]);
      }

      PorprovJadwal::query()->delete();
      PorprovJadwal::insert(array_map(fn (array $j) => array_combine(
        ['tanggal', 'waktu', 'cabor', 'nomor', 'atlet', 'lawan', 'venue', 'hasil', 'medali'],
        $j,
      ), $jadwal));

      Pengaturan::where('slug', 'porprov_tampil_beranda')->update(['value' => '1']);
      Pengaturan::where('slug', 'porprov_status')->update(['value' => 'sementara']);
    });

    $this->command?->info('Data contoh Porprov terisi: 17 kontingen, ' . count($jadwal) . ' jadwal kontingen Kendari.');
  }
}
