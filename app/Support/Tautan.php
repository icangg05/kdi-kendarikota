<?php

namespace App\Support;

/**
 * Tautan dokumen di halaman publik (Pengumuman, Arsip, Perda, Statistik): alamat yang bisa dibuka dan keterangan ke mana
 * tautan itu menuju, supaya warga tahu sebelum mengetuk (unduhan PDF/ZIP besar, Google Drive, situs lain).
 */
final class Tautan
{
  /**
   * URL dokumen: path unggahan ("dokumen/...") diarahkan ke /storage. Tautan yang tersalin ganda
   * ("https://drive.google.com/uc?...&id=https://drive.google.com/file/d/...") dipakai tautan terakhirnya.
   */
  public static function dokumen(?string $link): ?string
  {
    $link = trim((string) $link);

    if ($link === '') {
      return null;
    }

    $terakhir = strrpos($link, 'https://');
    if ($terakhir > 0) {
      $link = substr($link, $terakhir);
    }

    return str_starts_with($link, 'dokumen/') ? asset('storage/' . $link) : $link;
  }

  /** Jenis tujuan: "Google Drive", "Folder Google Drive", "PDF", "Excel", "Word", "PowerPoint", "ZIP", "Gambar", atau nama situs. */
  public static function jenis(?string $url): string
  {
    $url = (string) $url;
    $host = (string) parse_url($url, PHP_URL_HOST);
    $jalur = (string) parse_url($url, PHP_URL_PATH);
    $ekstensi = strtolower(pathinfo($jalur, PATHINFO_EXTENSION));

    return match (true) {
      (str_contains($host, 'drive.google.') || str_contains($host, 'docs.google.')) && str_contains($jalur, '/folders/') => 'Folder Google Drive',
      str_contains($host, 'drive.google.') || str_contains($host, 'docs.google.') => 'Google Drive',
      $ekstensi === 'pdf' => 'PDF',
      in_array($ekstensi, ['xls', 'xlsx', 'csv'], true) => 'Excel',
      in_array($ekstensi, ['doc', 'docx'], true) => 'Word',
      in_array($ekstensi, ['ppt', 'pptx'], true) => 'PowerPoint',
      in_array($ekstensi, ['zip', 'rar'], true) => 'ZIP',
      in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true) => 'Gambar',
      $host !== '' => preg_replace('/^www\./', '', $host),
      default => 'Dokumen',
    };
  }

  /** Kalimat pendek di samping tombol: "Dibuka di Google Drive", "Berkas PDF", "Dibuka di berita.kendarikota.go.id". */
  public static function keterangan(?string $url): string
  {
    $jenis = self::jenis($url);

    return match ($jenis) {
      'Google Drive', 'Folder Google Drive' => 'Dibuka di ' . $jenis,
      'PDF', 'Excel', 'Word', 'PowerPoint', 'ZIP', 'Gambar' => 'Berkas ' . $jenis,
      'Dokumen' => 'Dibuka di tab baru',
      default => 'Dibuka di ' . $jenis,
    };
  }
}
