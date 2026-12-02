<?php

/*
| Menu situs publik (navbar, footer, breadcrumb halaman dalam).
| Sumber sebelumnya: resources/js/lib/constant.tsx
*/

$kotaku = 'http://103.12.84.58/report';

return [
  // Survei Kepuasan Masyarakat (SPBE). Embed hanya mau tampil bila dibuka dari https://kendarikota.go.id
  // (dicek dari Referer, sesuai "host" di token URL); di localhost/domain lain survei menolak.
  'survei_kepuasan' => 'https://surveidigital.spbe.go.id/embed/survey/eyJzdXJ2ZXlfaWQiOjIsInNlcnZpY2VfaWQiOjEyOSwiaG9zdCI6Imh0dHBzOi8va2VuZGFyaWtvdGEuZ28uaWQiLCJrZXkiOiJ4aEJQTlFXNCJ9/embed/view/',

  'profil' => [
    'label' => 'Profil',
    'menu'  => [
      ['title' => 'Sejarah Kota Kendari', 'href' => '/profil/sejarah-kota-kendari', 'description' => 'Ketahui sejarah dan asal-usul perkembangan Kota Kendari'],
      ['title' => 'Visi & Misi', 'href' => '/profil/visi-misi', 'description' => 'Tujuan dan arah pembangunan Kota Kendari'],
      ['title' => 'Profil Wali Kota', 'href' => '/profil/walikota', 'description' => 'Informasi tentang Wali Kota Kendari saat ini'],
      ['title' => 'Profil Wakil Wali Kota', 'href' => '/profil/wakil-walikota', 'description' => 'Informasi tentang Wakil Wali Kota Kendari saat ini'],
      ['title' => 'Pejabat Pemerintah', 'href' => '/profil/pejabat-pemerintah', 'description' => 'Daftar pejabat yang bertugas di pemerintahan kota'],
      ['title' => 'Perangkat Daerah', 'href' => '/profil/perangkat-daerah', 'description' => 'Daftar perangkat daerah Pemerintah Kota Kendari beserta pimpinannya'],
      ['title' => 'Ruang Lingkup', 'href' => '/profil/ruang-lingkup', 'description' => 'Cakupan tugas, fungsi, dan kewenangan perangkat daerah Pemerintah Kota Kendari'],
      ['title' => 'Demografi', 'href' => '/profil/demografi', 'description' => 'Peta kecamatan dan batas kelurahan Kota Kendari beserta luas wilayahnya'],
    ],
  ],

  'event' => [
    'label' => 'Event',
    'menu'  => [
      ['title' => 'Agenda', 'href' => '/event/agenda', 'description' => 'Jadwal kegiatan resmi Wali Kota dan Pemerintah Kota Kendari'],
      ['title' => 'Pengumuman', 'href' => '/event/pengumuman', 'description' => 'Pengumuman dan dokumen resmi dari perangkat daerah Pemerintah Kota Kendari'],
      // 'pil' => false: tetap di dropdown Event navbar, tapi bukan pil antarhalaman Agenda/Pengumuman/Video. Halaman Porprov
      // berdiri sendiri tanpa pil (saran Kabid Kominfo: pengunjung Porprov mengira "Video Kegiatan" di sebelahnya video lomba).
      ['title' => 'Porprov XV 2026', 'href' => '/porprov2026', 'description' => 'Perolehan medali, jadwal & hasil pertandingan Kontingen Kota Kendari', 'pil' => false],
      ['title' => 'Video Kegiatan', 'href' => '/event/video', 'description' => 'Video program dan kegiatan Pemerintah Kota Kendari dari kanal YouTube resmi'],
    ],
  ],

  // Tautan tunggal di navbar (urutan sesuai tampilan).
  'tunggal' => [
    'arsip'            => ['label' => 'Arsip', 'url' => '/arsip', 'description' => 'Dokumen anggaran, perencanaan, laporan kinerja, dan statistik Pemerintah Kota Kendari'],
    'peraturan-daerah' => ['label' => 'Peraturan Daerah', 'url' => '/peraturan-daerah', 'description' => 'Peraturan Daerah Kota Kendari, dengan tautan ke naskah lengkap di JDIH Kota Kendari'],
    'statistik'        => ['label' => 'Statistik', 'url' => '/statistik', 'description' => 'Publikasi statistik Kota Kendari: Kota Kendari Dalam Angka dan PDRB'],
    'ppid'             => ['label' => 'PPID', 'url' => '/ppid', 'description' => 'Layanan informasi publik dan dokumentasi resmi Pemerintah Kota Kendari'],
    // Menggantikan slot Program Kotaku di navbar (Kotaku kini di footer, dialog "Program Kotaku").
    'laporan-keuangan' => ['label' => 'Laporan Keuangan', 'url' => '/laporan-keuangan', 'description' => 'Laporan Keuangan Pemerintah Daerah (LKPD) yang telah diaudit BPK, APBD, dan pertanggungjawabannya'],
  ],

  'kotaku' => [
    'label' => 'Program Kotaku',
    'menu'  => [
      ['label' => 'Tentang Kotaku', 'url' => 'https://kotaku.pu.go.id/page/6880/tentang-program-kota-tanpa-kumuh-kotaku'],
      ['label' => 'Dokumen', 'subMenu' => [
        ['label' => 'SK Pengurangan Kumuh 2020', 'url' => '/storage/dokumen/program-kotaku/SK-Kumuh-Walikota-Kendari-2020.pdf'],
        ['label' => 'Lokasi & Besaran Bantuan Kegiatan Infrastruktur Berbasis Masyarakat', 'subMenu' => [
          ['label' => 'Tahun 2017', 'url' => '/storage/dokumen/program-kotaku/1-surat-daftar-lokasi-dan-alokasi-bantuan-pemerintah-2017.pdf'],
          ['label' => 'Tahun 2018', 'url' => '/storage/dokumen/program-kotaku/180522-DAFLOK-BDI-2018.pdf'],
          ['label' => 'Tahun 2019', 'url' => '/storage/dokumen/program-kotaku/surat-dir-pkp-no-bw-0901-ttg-lokasi-alokasi-bpm-2019-nsup-kotaku.pdf'],
          ['label' => 'Tahun 2020', 'url' => '/storage/dokumen/program-kotaku/Kepmen-PUPR-167-Lokasi-IBM-TA-2020.pdf'],
          ['label' => 'Tahun 2021', 'url' => '/storage/dokumen/program-kotaku/20210222-Kepmen-PUPR-No-177-KPTS-M-2021-penetapan-lokasi-dan-besaran-bantuan-kegiatan-IBM-2021.pdf'],
        ]],
      ]],
      ['label' => 'Profil Kumuh', 'subMenu' => [
        ['label' => 'Profil Kumuh 19 Parameter', 'url' => 'http://103.12.84.58/slum/profil/umum'],
        ['label' => 'Profil Kumuh 16 Parameter', 'url' => 'http://103.12.84.58/slum/profil16p/umum'],
      ]],
      ['label' => 'Realisasi Kegiatan Skala Kawasan', 'subMenu' => [
        ['label' => 'Informasi Umum', 'url' => "$kotaku/skala_kawasan/informasi_umum_kawasan?prop=74"],
        ['label' => 'Lelang Progres', 'url' => "$kotaku/skala_kawasan/progres_lelang?prop=74"],
        ['label' => 'Selesai Lelang', 'url' => "$kotaku/skala_kawasan/selesai_lelang?prop=74"],
        ['label' => 'Progres Pembayaran', 'url' => "$kotaku/skala_kawasan/progres_pembayaran?prop=74"],
        ['label' => 'Output Kegiatan', 'url' => "$kotaku/skala_kawasan/output_kegiatan?kota=7471"],
      ]],
      ['label' => 'Realisasi Kegiatan Kolaborasi', 'subMenu' => array_map(
        fn ($th) => ['label' => "Tahun $th", 'url' => "$kotaku/kolaborasi_wb?th=$th&tha=$th&Kota=7471"],
        range(2015, 2021),
      )],
      ['label' => 'Realisasi Kegiatan Skala Lingkungan', 'subMenu' => array_map(
        fn ($th) => ['label' => "Tahun $th", 'url' => "$kotaku/pencairan?th=$th&blm=1&Kota=7471"],
        range(2017, 2021),
      )],
      ['label' => 'Foto Kegiatan Skala Kawasan', 'subMenu' => array_map(
        fn ($th) => ['label' => "Tahun $th", 'url' => "$kotaku/foto_realisasi_kegiatan_kawasan?th=$th&prop=74"],
        [2019, 2021],
      )],
      ['label' => 'Foto Kegiatan Padat Karya', 'subMenu' => array_map(
        fn ($th) => ['label' => "Tahun $th", 'url' => "$kotaku/realisasi_kegiatan?th=$th&prop=74"],
        range(2019, 2021),
      )],
    ],
  ],
];
