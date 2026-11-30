<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Bagian PPID (Layanan Informasi Publik): menu, kategori informasi, penyamaran data pemohon, dan batas waktu layanan. */
final class Ppid
{
  /** Pil antarhalaman PPID (kerangka). */
  public const MENU = [
    ['title' => 'Layanan', 'href' => '/ppid'],
    ['title' => 'Daftar Informasi', 'href' => '/ppid/daftar-informasi'],
    ['title' => 'Lacak Status', 'href' => '/ppid/lacak-status'],
    ['title' => 'Profil PPID', 'href' => '/ppid/profil'],
    ['title' => 'IPKD', 'href' => '/ppid/ipkd'],
  ];

  /** Kategori informasi publik (UU 14/2008 Pasal 9–11), dengan penjelasan satu kalimat untuk warga. */
  public const KATEGORI = [
    'informasi-berkala' => [
      'label'    => 'Informasi Berkala',
      'aksen'    => 'Berkala',
      'definisi' => 'Diumumkan rutin, sekurang-kurangnya enam bulan sekali: laporan keuangan, kinerja, dan program.',
    ],
    'informasi-serta-merta' => [
      'label'    => 'Informasi Serta Merta',
      'aksen'    => 'Serta Merta',
      'definisi' => 'Diumumkan segera tanpa penundaan karena menyangkut hajat hidup orang banyak dan ketertiban umum, seperti peringatan dini bencana dan wabah penyakit.',
    ],
    'informasi-setiap-saat' => [
      'label'    => 'Informasi Setiap Saat',
      'aksen'    => 'Setiap Saat',
      'definisi' => 'Tersedia dan dapat diminta kapan pun, seperti daftar informasi publik, keputusan dan kebijakan beserta dokumen pendukungnya, serta perjanjian dengan pihak ketiga.',
    ],
  ];

  /** Janji layanan PPID (banner form permohonan) dan batas menurut UU 14/2008 Pasal 22 ayat 7–8. */
  public const HARI_TARGET = 7;
  public const HARI_KERJA_BATAS = 10;
  public const HARI_KERJA_PERPANJANGAN = 7;

  /** "Raden Saleh Syarif" -> "R**** S**** S*****" (huruf pertama tiap kata; maksimal 5 bintang). */
  public static function samarkanNama(?string $nama): string
  {
    return collect(preg_split('/\s+/u', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY))
      ->map(fn ($kata) => mb_substr($kata, 0, 1) . str_repeat('*', min(5, max(2, mb_strlen($kata) - 1))))
      ->implode(' ');
  }

  /** "081234567890" -> "0812*****890". */
  public static function samarkanHp(?string $hp): string
  {
    $angka = preg_replace('/\D/', '', (string) $hp);

    return strlen($angka) < 7 ? str_repeat('*', strlen($angka)) : substr($angka, 0, 4) . str_repeat('*', strlen($angka) - 7) . substr($angka, -3);
  }

  /** Tanggal + N hari kerja (Senin–Jumat; hari libur nasional tidak dihitung, jadi ini perkiraan). */
  public static function tambahHariKerja(Carbon $mulai, int $hari): Carbon
  {
    $tanggal = $mulai->copy()->startOfDay();
    while ($hari > 0) {
      $tanggal->addDay();
      if (! $tanggal->isWeekend()) {
        $hari--;
      }
    }

    return $tanggal;
  }

  /** Remah PPID: Beranda › PPID › ... (item terakhir = halaman ini). */
  public static function remah(array ...$item): array
  {
    return [['PPID', '/ppid'], ...$item];
  }
}
