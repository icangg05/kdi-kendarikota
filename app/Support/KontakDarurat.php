<?php

namespace App\Support;

/**
 * Daftar kontak darurat untuk tombol melayang di situs publik (components/public/kontak-darurat).
 * Diatur admin di Pengaturan → "Kontak Darurat" (slug pengaturan `kontak_darurat`, JSON).
 * Selama belum diatur, dipakai nomor darurat nasional yang berlaku di seluruh Indonesia, termasuk Kendari.
 * Nomor lokal instansi (Damkar, Polresta, BPBD, dsb.) ditambahkan admin dari data resmi, bukan dikarang di sini.
 */
final class KontakDarurat
{
  /** Pilihan ikon di admin => nama ikon lucide (resources/icons/lucide.php). */
  public const IKON = [
    'telepon' => 'phone',
    'sirene' => 'siren',
    'polisi' => 'shield',
    'damkar' => 'flame',
    'ambulans' => 'ambulance',
    'sar' => 'life-buoy',
  ];

  public const LABEL_IKON = [
    'telepon' => 'Telepon',
    'sirene' => 'Sirene (darurat umum)',
    'polisi' => 'Perisai (kepolisian)',
    'damkar' => 'Api (pemadam kebakaran)',
    'ambulans' => 'Ambulans (kesehatan)',
    'sar' => 'Pelampung (SAR / bencana)',
  ];

  /** Nomor darurat nasional. */
  public const BAWAAN = [
    ['nama' => 'Panggilan Darurat', 'nomor' => '112', 'keterangan' => 'Layanan darurat terpadu, 24 jam', 'ikon' => 'sirene'],
    ['nama' => 'Kepolisian', 'nomor' => '110', 'keterangan' => 'Laporan tindak kejahatan dan gangguan keamanan', 'ikon' => 'polisi'],
    ['nama' => 'Pemadam Kebakaran', 'nomor' => '113', 'keterangan' => 'Kebakaran dan penyelamatan', 'ikon' => 'damkar'],
    ['nama' => 'Ambulans / Gawat Darurat', 'nomor' => '118 / 119', 'keterangan' => 'Kegawatdaruratan medis', 'ikon' => 'ambulans'],
    ['nama' => 'SAR (Basarnas)', 'nomor' => '115', 'keterangan' => 'Pencarian dan pertolongan: kecelakaan, orang hilang, bencana', 'ikon' => 'sar'],
  ];

  /** @return list<array{nama:string, nomor:string, keterangan:?string, ikon:string}> */
  public static function daftar(): array
  {
    $tersimpan = json_decode((string) app(PortalData::class)->setelan('kontak_darurat'), true);

    $daftar = collect(is_array($tersimpan) ? $tersimpan : [])
      ->filter(fn ($k) => is_array($k) && filled($k['nama'] ?? null) && filled($k['nomor'] ?? null))
      ->values()
      ->all();

    return $daftar ?: self::BAWAAN;
  }

  /** "118 / 119" => [['tampil' => '118', 'tel' => '118'], ['tampil' => '119', 'tel' => '119']]. */
  public static function nomor(string $nomor): array
  {
    return collect(preg_split('/\s*[\/,]\s*/', trim($nomor)))
      ->filter()
      ->map(fn (string $n) => ['tampil' => $n, 'tel' => preg_replace('/[^0-9+]/', '', $n)])
      ->filter(fn (array $n) => $n['tel'] !== '')
      ->values()
      ->all();
  }

  public static function ikon(?string $kunci): string
  {
    return self::IKON[$kunci] ?? 'phone';
  }
}
