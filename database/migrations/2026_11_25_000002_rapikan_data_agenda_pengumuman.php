<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Koreksi data Agenda dan Pengumuman bawaan impor (kendarikota_portal.sql) yang tampil di /event/agenda dan
   * /event/pengumuman: huruf kapital semua, awal huruf kecil, pemenggalan baris hasil salin dari PDF, spasi/tanda baca
   * tertinggal, salah ketik ("rancangn"), nama kegiatan yang terpotong ("Menghadiri Acara Peringatan (HUT)"),
   * "Walikota" -> "Wali Kota", dan satu pengumuman ganda.
   *
   * Aman dijalankan ulang dan aman bila admin sudah menyunting: tiap kolom hanya diubah bila isinya masih persis nilai
   * lama. down() mengembalikan nilai lama.
   *
   * @var array<string, array<int, array<string, array{0: string, 1: string}>>> [tabel => [id => [kolom => [lama, baru]]]]
   */
  private const KOREKSI = [
    'agenda' => [
      1 => [
        'nama' => [
          'SIDANG PARIPURNA DPRD KOTA KENDARI',
          'Sidang Paripurna DPRD Kota Kendari',
        ],
        'deskripsi' => [
          'MENDENGARKAN PIDATO PRESIDEN RI DALAM RANGKA HUT RI KE-76',
          'Mendengarkan pidato Presiden RI dalam rangka HUT RI ke-76.',
        ],
        'lokasi' => [
          'KANTOR DPRD KOTA KENDARI',
          'Kantor DPRD Kota Kendari',
        ],
      ],
      2 => [
        'nama' => [
          'UPACARA',
          'Upacara Peringatan HUT RI ke-76',
        ],
        'deskripsi' => [
          'UPACARA PERINGATAN HUT RI KE-76 ',
          'Upacara peringatan Hari Ulang Tahun Kemerdekaan Republik Indonesia ke-76.',
        ],
        'lokasi' => [
          'PELATARAN RUJAB WALIKOTA KENDARI',
          'Pelataran Rumah Jabatan Wali Kota Kendari',
        ],
      ],
      3 => [
        'nama' => [
          'Pemantauan proses pembersihan dan pemangkasan pohon',
          'Pemantauan Proses Pembersihan dan Pemangkasan Pohon',
        ],
        'deskripsi' => [
          "turun langsung ke lapangan untuk memantau proses pembersihan dan pemangkasan pohon\nyang berpotensi membahayakan keselamatan warga",
          'Turun langsung ke lapangan untuk memantau proses pembersihan dan pemangkasan pohon yang berpotensi membahayakan keselamatan warga.',
        ],
      ],
      4 => [
        'nama' => [
          'PELANTIKAN DAN PENGAMBILAN SUMPAH JABATAN',
          'Pelantikan dan Pengambilan Sumpah Jabatan',
        ],
        'deskripsi' => [
          'melantik dan mengambil sumpah jabatan pejabat fungsional tertentu lingkup Pemerintah Kota Kendari',
          'Melantik dan mengambil sumpah jabatan pejabat fungsional tertentu lingkup Pemerintah Kota Kendari.',
        ],
        'lokasi' => [
          'Ruang Samaturu Gedung Balaikota Kendari',
          'Ruang Samaturu, Gedung Balai Kota Kendari',
        ],
      ],
      5 => [
        'nama' => [
          'Rapat Koordinasi Rilis Indeks Harga konsumen (IHK) ',
          'Rapat Koordinasi Rilis Indeks Harga Konsumen (IHK)',
        ],
        'deskripsi' => [
          'Rapat Koordinasi Rilis Indeks Harga konsumen (IHK) Kota Kendari yang digelar Badan Pusat Statistik (BPS) Kota Kendari',
          'Rapat koordinasi rilis Indeks Harga Konsumen (IHK) Kota Kendari yang digelar Badan Pusat Statistik (BPS) Kota Kendari.',
        ],
      ],
      6 => [
        'deskripsi' => [
          'rapat terkait pembebasan Bea Perolehan Hak atas Tanah dan Bangunan (BPHTB) bagi masyarakat berpenghasilan rendah ',
          'Rapat terkait pembebasan Bea Perolehan Hak atas Tanah dan Bangunan (BPHTB) bagi masyarakat berpenghasilan rendah.',
        ],
        'lokasi' => [
          'Ruang Rapat Walikota Kendari',
          'Ruang Rapat Wali Kota Kendari',
        ],
      ],
      7 => [
        'deskripsi' => [
          'Apel Siaga Gabungan yang diikuti seluruh RT dan RW se Kecamatan Baruga.',
          'Apel siaga gabungan yang diikuti seluruh RT dan RW se-Kecamatan Baruga.',
        ],
        'lokasi' => [
          'Kantor Camat Baruga.',
          'Kantor Camat Baruga',
        ],
      ],
      8 => [
        'nama' => [
          'Pemeriksaan CALHAJ',
          'Pemeriksaan Calon Jemaah Haji',
        ],
        'deskripsi' => [
          'Pemeriksaan calon jemaah haji ',
          'Pemeriksaan calon jemaah haji.',
        ],
        'lokasi' => [
          'Puskesmas Lepo-lepo kota Kendari.',
          'Puskesmas Lepo-Lepo, Kota Kendari',
        ],
      ],
      9 => [
        'nama' => [
          'Menghadiri Acara Peringatan  (HUT) ',
          'Menghadiri Peringatan HUT ke-21 Kabupaten Kolaka Utara',
        ],
        'deskripsi' => [
          'Menghadiri acara peringatan Hari Ulang Tahun (HUT) ke-21 tahun 2025 Pemda Kolaka Utara .',
          'Menghadiri acara peringatan Hari Ulang Tahun (HUT) ke-21 tahun 2025 Pemda Kolaka Utara.',
        ],
      ],
      10 => [
        'nama' => [
          'Rapat Umum Pemegang Saham Luar Biasa ',
          'Rapat Umum Pemegang Saham Luar Biasa',
        ],
        'deskripsi' => [
          "mengikuti Rapat Umum Pemegang Saham Luar Biasa (RUPS LB) tahun 2025, PD Bank\nPerkreditan Rakyat Bank Bahteramas Sulawesi Tenggara ",
          'Mengikuti Rapat Umum Pemegang Saham Luar Biasa (RUPS LB) tahun 2025 PD Bank Perkreditan Rakyat Bank Bahteramas Sulawesi Tenggara.',
        ],
        'lokasi' => [
          'Aula Merah Putih rumah jabatan Gubernur Sulawesi Tenggara,',
          'Aula Merah Putih, Rumah Jabatan Gubernur Sulawesi Tenggara',
        ],
      ],
      11 => [
        'deskripsi' => [
          "Rapat Paripurna Penyerahan tiga rancangn Peraturan daerah (Raperda) tentang\nPengurangan Penggunaan Kemasan Plastik Sekali Pakai, Raperda Pengendalian dan\nPengawasan Minuman Beralkohol dan Raperda Pemajuan Kebudayaan",
          'Rapat paripurna penyerahan tiga rancangan peraturan daerah (raperda), yaitu Raperda tentang Pengurangan Penggunaan Kemasan Plastik Sekali Pakai, Raperda Pengendalian dan Pengawasan Minuman Beralkohol, dan Raperda Pemajuan Kebudayaan.',
        ],
        'lokasi' => [
          'Ruang Rapat Paripurna DPRD kota Kendari.',
          'Ruang Rapat Paripurna DPRD Kota Kendari',
        ],
      ],
      12 => [
        'deskripsi' => [
          "Menghadiri Hari Ulang Tahun (HUT) ke -21 Kabupaten Kolaka Utara dipimpin oleh Wakil\nKetua Komisi II DPR RI, Bahtera Banong sebagai inspektur upacara",
          'Menghadiri Hari Ulang Tahun (HUT) ke-21 Kabupaten Kolaka Utara yang dipimpin oleh Wakil Ketua Komisi II DPR RI, Bahtera Banong, sebagai inspektur upacara.',
        ],
      ],
      13 => [
        'deskripsi' => [
          "Membuka rapat persiapan pelaksanaan pembukaan Seleksi Tilawatil Quran dan\nMusabaqah Hadits (STQH) ke-28, yang dihadiri oleh Ketua Majelis Ulama Indonesia (MUI)\nKota Kendari, mewakili KanKemenag, Asisten I, serta para camat, lurah, kepala KUA,\nkepala pondok pesantren.",
          'Membuka rapat persiapan pelaksanaan pembukaan Seleksi Tilawatil Quran dan Musabaqah Hadits (STQH) ke-28, yang dihadiri oleh Ketua Majelis Ulama Indonesia (MUI) Kota Kendari, perwakilan Kankemenag, Asisten I, serta para camat, lurah, kepala KUA, dan kepala pondok pesantren.',
        ],
        'lokasi' => [
          'Aula Samaturu Balai Kota Kendari',
          'Aula Samaturu, Balai Kota Kendari',
        ],
      ],
      14 => [
        'deskripsi' => [
          "Hadir dalam pisah sambut Kepala Kepolisian Resor Kota (Kapolresta) Kendari dari Kombes\nPol. Aris Tri Yunarko kepada Kombes Pol. Eko Widiantoro",
          'Hadir dalam pisah sambut Kepala Kepolisian Resor Kota (Kapolresta) Kendari dari Kombes Pol. Aris Tri Yunarko kepada Kombes Pol. Eko Widiantoro.',
        ],
        'lokasi' => [
          'Aula Kapolresta Kendari',
          'Aula Polresta Kendari',
        ],
      ],
      15 => [
        'deskripsi' => [
          "Mengikuti Rakor Pengendalian Inflasi membahas perkembangan harga sejumlah komoditas\npenting di pasar, dengan fokus utama pada stabilitas harga dan pemantauan inflasi",
          'Mengikuti rakor pengendalian inflasi yang membahas perkembangan harga sejumlah komoditas penting di pasar, dengan fokus utama pada stabilitas harga dan pemantauan inflasi.',
        ],
      ],
      16 => [
        'deskripsi' => [
          "penandatanganan Perjanjian Kinerja lingkup Organisasi Perangkat Daerah\n(OPD) Tahun 2025 yang dirangkaikan dengan Laporan Pengendalian dan Evaluasi rencana\nkerja Pemerintah Daerah (Renja) Tahun 2024, yang dihadiri Kepala OPD, Staf Ahli, Asisten,\nKabag, dan Camat ",
          'Penandatanganan perjanjian kinerja lingkup Organisasi Perangkat Daerah (OPD) tahun 2025 yang dirangkaikan dengan Laporan Pengendalian dan Evaluasi Rencana Kerja Pemerintah Daerah (Renja) tahun 2024, dihadiri kepala OPD, staf ahli, asisten, kepala bagian, dan camat.',
        ],
        'lokasi' => [
          'Aula Samaturu',
          'Aula Samaturu, Balai Kota Kendari',
        ],
      ],
      17 => [
        'deskripsi' => [
          'Mengikuti rapat koordinasi ketahanan pangan melalui daring',
          'Mengikuti rapat koordinasi ketahanan pangan melalui daring.',
        ],
      ],
      18 => [
        'nama' => [
          'Rapat bersama kadin Kota Kendari',
          'Rapat Bersama Kadin Kota Kendari',
        ],
        'deskripsi' => [
          'Hadir dalam rapat bersama kadin Kota Kendari untuk mengelola sejumlah aset pemerintah Kota Kendari',
          'Hadir dalam rapat bersama Kadin Kota Kendari untuk mengelola sejumlah aset Pemerintah Kota Kendari.',
        ],
        'lokasi' => [
          'Ruang Rapat Walikota Kendari ',
          'Ruang Rapat Wali Kota Kendari',
        ],
      ],
      19 => [
        'deskripsi' => [
          "menerima Laporan Hasil Pemeriksaan (LHP) dan DTT Semester II Pemerintah Kota Kendari\nTahun 2024 dari Badan Pemeriksa Keuangan (BPK) Perwakilan Provinsi Sulawesi Tenggara.\nPenyerahan LHP",
          'Menerima Laporan Hasil Pemeriksaan (LHP) dan DTT Semester II Pemerintah Kota Kendari tahun 2024 dari Badan Pemeriksa Keuangan (BPK) Perwakilan Provinsi Sulawesi Tenggara.',
        ],
        'lokasi' => [
          'Ruang Rapat Kantor BPK Perwakilan Prov. Sultra. ',
          'Ruang Rapat Kantor BPK Perwakilan Provinsi Sulawesi Tenggara',
        ],
      ],
      20 => [
        'nama' => [
          'sosialisasi pencegahan dan pemberantasan penyalahgunaan dan peredaran gelap narkotika',
          'Sosialisasi Pencegahan dan Pemberantasan Penyalahgunaan dan Peredaran Gelap Narkotika',
        ],
        'deskripsi' => [
          "membuka sosialisasi pencegahan dan pemberantasan penyalahgunaan dan peredaran gelap\nnarkotika dan sosialisasi pengelolaan sampah di satuan pendidikan dengan tema \"Kota\nKendari Kompak Bersama Perangi Narkoba, Wujudkan Satuan Pendidikan yang Bersih,\nAman, dan nyaman\". Kegiatan ini dihadiri oleh kepala sekolah dari tingkat TK, SD, dan\nSMP se-Kota Kendari",
          'Membuka sosialisasi pencegahan dan pemberantasan penyalahgunaan dan peredaran gelap narkotika serta sosialisasi pengelolaan sampah di satuan pendidikan dengan tema "Kota Kendari Kompak Bersama Perangi Narkoba, Wujudkan Satuan Pendidikan yang Bersih, Aman, dan Nyaman". Kegiatan ini dihadiri kepala sekolah tingkat TK, SD, dan SMP se-Kota Kendari.',
        ],
        'lokasi' => [
          'Aula Samaturu, Kantor Balai Kota Kendari',
          'Aula Samaturu, Balai Kota Kendari',
        ],
      ],
      21 => [
        'nama' => [
          'Apel bersama Kepala OPD',
          'Apel Bersama Kepala OPD',
        ],
        'deskripsi' => [
          'apel bersama Kepala OPD terkait, Camat Wua-Wua, para lurah, serta ketua RT dan RW lingkup wilayah Kecamatan Wua-Wua',
          'Apel bersama kepala OPD terkait, Camat Wua-Wua, para lurah, serta ketua RT dan RW lingkup wilayah Kecamatan Wua-Wua.',
        ],
      ],
      22 => [
        'deskripsi' => [
          'meluncurkan program Makan Bergizi Gratis (MBG) di Sekolah Dasar (SD) Negeri 67 Kendari',
          'Meluncurkan program Makan Bergizi Gratis (MBG) di Sekolah Dasar (SD) Negeri 67 Kendari.',
        ],
      ],
      23 => [
        'nama' => [
          'Apel Gabungan ',
          'Apel Gabungan',
        ],
        'deskripsi' => [
          "pimpin langsung Apel Gabungan yang diikuti seluruh RT dan RW se-Kecamatan Kadia, dan\ndilanjutkan dengan sosialisasi pungutan retribusi sampah.",
          'Memimpin langsung apel gabungan yang diikuti seluruh RT dan RW se-Kecamatan Kadia, dilanjutkan dengan sosialisasi pungutan retribusi sampah.',
        ],
      ],
      24 => [
        'nama' => [
          'kegiatan Karya Bhakti',
          'Kegiatan Karya Bhakti',
        ],
        'deskripsi' => [
          "Pj. Wali Kota Kendari, Parinringi, SE,. M. Si \nMemantau langsung kegiatan Karya Bhakti yang dilakukan bersama Kalapas kelas II A Kendari ",
          'Pj. Wali Kota Kendari, Parinringi, S.E., M.Si., memantau langsung kegiatan karya bhakti yang dilakukan bersama Kalapas Kelas IIA Kendari.',
        ],
      ],
      25 => [
        'deskripsi' => [
          "Pj. Wali Kota Kendari,Parinringi, SE,. M. Si menyempatkan untuk melihat langsung lokasi perkebunan warga binaan yang dibimbing oleh\nKalapas kelas II A Kendari. Dalam kunjungannya, Pj. Wali Kota Kendari juga berkesempatan memetik langsung tanaman Jagung serta ikut menanam tanaman Daun Bawang",
          'Pj. Wali Kota Kendari, Parinringi, S.E., M.Si., menyempatkan melihat langsung lokasi perkebunan warga binaan yang dibimbing oleh Kalapas Kelas IIA Kendari. Dalam kunjungannya, Pj. Wali Kota Kendari juga memetik langsung tanaman jagung serta ikut menanam daun bawang.',
        ],
        'lokasi' => [
          'Lapas kelas II A Kendari',
          'Lapas Kelas IIA Kendari',
        ],
      ],
    ],
    'pengumuman' => [
      1 => [
        'judul' => [
          'Ringkasan APBD Kota Kendari Tahun 2019',
          'Ringkasan APBD Kota Kendari Tahun Anggaran 2019',
        ],
      ],
      4 => [
        'judul' => [
          'Kota Kendari dalam angka 2021',
          'Kota Kendari Dalam Angka 2021',
        ],
      ],
      5 => [
        'sumber' => [
          'BPKAD KOTA KENDARI',
          'BPKAD Kota Kendari',
        ],
      ],
    ],
  ];

  /** Pengumuman ganda: berkas Google Drive yang sama dengan pengumuman id 2 (judul sama, tautan tanpa "view"). */
  private const GANDA = [
    'id'      => 3,
    'judul'   => 'Ringkasan APBD Kota Kendari Tahun Anggaran 2021',
    'link'    => 'https://drive.google.com/file/d/1ZHht8rquukTYYOFmkUUvjNTmG-PcCbe1/',
    'tanggal' => '2023-02-04 09:32:41',
    'sumber'  => 'BPKAD Kota Kendari',
  ];

  public function up(): void
  {
    $this->terapkan(0, 1);

    if (Schema::hasTable('pengumuman')
      && DB::table('pengumuman')->where('id', 2)->where('link', 'like', '%1ZHht8rquukTYYOFmkUUvjNTmG-PcCbe1%')->exists()) {
      DB::table('pengumuman')->where('id', self::GANDA['id'])->where('judul', self::GANDA['judul'])
        ->where('link', self::GANDA['link'])->delete();
    }
  }

  public function down(): void
  {
    $this->terapkan(1, 0);

    if (Schema::hasTable('pengumuman') && ! DB::table('pengumuman')->where('id', self::GANDA['id'])->exists()) {
      DB::table('pengumuman')->insert(self::GANDA);
    }
  }

  /** Ganti nilai indeks $dari menjadi nilai indeks $ke, hanya pada baris yang isinya masih nilai $dari. */
  private function terapkan(int $dari, int $ke): void
  {
    foreach (self::KOREKSI as $tabel => $daftar) {
      if (! Schema::hasTable($tabel)) {
        continue;
      }

      foreach ($daftar as $id => $kolom) {
        foreach ($kolom as $nama => $nilai) {
          DB::table($tabel)->where('id', $id)->where($nama, $nilai[$dari])->update([$nama => $nilai[$ke]]);
        }
      }
    }
  }
};
