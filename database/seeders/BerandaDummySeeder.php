<?php

namespace Database\Seeders;

use App\Models\Agenda;
use App\Models\Pengumuman;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh agenda dan pengumuman untuk mencoba tampilan beranda (kartu "Hari ini di Kendari" dan halaman
 * /event/agenda, /event/pengumuman). Tanggal dihitung dari hari ini, jadi selalu masuk jendela beranda
 * (agenda 7 hari ke depan, pengumuman 90 hari terakhir).
 *
 * Jalankan : php artisan db:seed --class=BerandaDummySeeder   (aman diulang: baris contoh lama dihapus dulu)
 * Hapus    : php artisan tinker --execute="Database\Seeders\BerandaDummySeeder::hapus();"
 */
class BerandaDummySeeder extends Seeder
{
  private const AGENDA = [
    // [hari dari sekarang, jam, nama, lokasi, deskripsi]
    [1, '08:00', 'Apel Pagi dan Penyerahan SK PPPK Pemerintah Kota Kendari', 'Pelataran Kantor Wali Kota Kendari', 'Apel pagi bersama seluruh ASN dilanjutkan penyerahan surat keputusan PPPK formasi tahun berjalan.'],
    [3, '09:00', 'Rapat Koordinasi Persiapan Porprov XV Sultra 2026', 'Aula Bahteramas, Balai Kota Kendari', 'Rapat koordinasi panitia daerah, perangkat daerah, dan KONI Kota Kendari menjelang Porprov XV.'],
    [5, '07:30', 'Kendari Bersih: Gerakan Kebersihan Serentak Kecamatan', 'Kawasan Teluk Kendari (Kendari Beach)', 'Gerakan bersih-bersih serentak bersama warga, pelajar, dan komunitas di 11 kecamatan.'],
    [6, '13:30', 'Sosialisasi Layanan Permohonan Informasi Publik (PPID)', 'Ruang Rapat Diskominfo Kota Kendari', 'Sosialisasi tata cara permohonan dan keberatan informasi publik bagi PPID pelaksana perangkat daerah.'],
  ];

  private const PENGUMUMAN = [
    // [hari ke belakang, judul, sumber]
    [1, 'Jadwal Pelayanan Administrasi Kependudukan Selama Libur Akhir Tahun', 'Dinas Kependudukan dan Pencatatan Sipil'],
    [4, 'Penerimaan Usulan Penerima Bantuan Beasiswa Kota Kendari Tahun 2027', 'Bagian Kesejahteraan Rakyat Setda Kota Kendari'],
    [9, 'Penutupan Sementara Ruas Jalan Saranani untuk Pemeliharaan Drainase', 'Dinas Pekerjaan Umum dan Penataan Ruang'],
    [21, 'Hasil Seleksi Administrasi Calon Anggota Satgas Kebersihan Kelurahan', 'Dinas Lingkungan Hidup dan Kehutanan'],
  ];

  public function run(): void
  {
    self::hapus();
    $hariIni = Carbon::now('Asia/Makassar')->startOfDay();

    foreach (self::AGENDA as [$hari, $jam, $nama, $lokasi, $deskripsi]) {
      Agenda::create([
        'nama' => $nama,
        'deskripsi' => $deskripsi,
        'tanggal' => $hariIni->copy()->addDays($hari)->setTimeFromTimeString($jam),
        'lokasi' => $lokasi,
      ]);
    }

    foreach (self::PENGUMUMAN as [$hari, $judul, $sumber]) {
      Pengumuman::create([
        'judul' => $judul,
        'link' => 'https://kendarikota.go.id/event/pengumuman',
        'tanggal' => $hariIni->copy()->subDays($hari)->setTime(9, 0),
        'sumber' => $sumber,
      ]);
    }
  }

  /** Menghapus hanya baris contoh dari seeder ini (dicocokkan dengan nama/judul), data asli tidak tersentuh. */
  public static function hapus(): void
  {
    Agenda::whereIn('nama', array_column(self::AGENDA, 2))->delete();
    Pengumuman::whereIn('judul', array_column(self::PENGUMUMAN, 1))->delete();
  }
}
