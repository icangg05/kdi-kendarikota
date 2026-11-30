<?php

namespace App\Support;

/**
 * Perapian teks isian admin untuk tampilan publik (isi database tidak diubah): pemenggalan baris hasil salin dari PDF
 * dan spasi ganda jadi satu spasi, tanpa spasi sebelum tanda baca, huruf pertama kapital.
 */
final class Teks
{
  public static function rapi(?string $teks): string
  {
    $teks = preg_replace('/\s+/u', ' ', (string) $teks);
    $teks = preg_replace(['/\s+([.,;:!?)])/u', '/\(\s+/u'], ['$1', '('], $teks);

    return trim($teks);
  }

  /** Judul, nama kegiatan, nama tempat: tanpa titik/koma yang tertinggal di akhir. */
  public static function judul(?string $teks): string
  {
    return self::kapitalAwal(rtrim(self::rapi($teks), ' .,;:'));
  }

  /**
   * Judul resmi (perda, dokumen): seperti judul(), dengan kata tugas di tengah judul berhuruf kecil sesuai PUEBI
   * ("Tanggung Jawab Sosial Dan Lingkungan" -> "Tanggung Jawab Sosial dan Lingkungan"). Singkatan tidak diubah.
   */
  public static function judulResmi(?string $teks): string
  {
    $teks = self::judul($teks);
    $kataTugas = 'dan|atau|atas|tentang|pada|dalam|untuk|di|ke|dari|yang|bagi|serta|dengan|terhadap|oleh';

    return preg_replace_callback('/(?<=\s)(' . $kataTugas . ')(?=\s)/iu', fn ($m) => mb_strtolower($m[1]), $teks);
  }

  /** Keterangan: diakhiri tanda titik bila belum ada tanda baca penutup. */
  public static function kalimat(?string $teks): string
  {
    $teks = self::kapitalAwal(rtrim(self::rapi($teks), ' ,;:'));

    return $teks === '' || preg_match('/[.!?"”]$/u', $teks) ? $teks : $teks . '.';
  }

  private static function kapitalAwal(string $teks): string
  {
    return mb_strtoupper(mb_substr($teks, 0, 1)) . mb_substr($teks, 1);
  }
}
