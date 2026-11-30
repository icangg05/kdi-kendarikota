<?php

namespace App\Models\Concerns;

/**
 * Kolom `deskripsi` berisi HTML dari editor teks admin (x-admin.editor); data lama bisa berupa teks biasa. Pakai
 * deskripsiTeks() untuk kutipan satu baris dan deskripsiHtml() untuk isi lengkap (modal detail di portal).
 * Dipakai Agenda dan Pengumuman.
 */
trait DeskripsiEditor
{
  /** Deskripsi sebagai teks biasa satu baris (tag HTML dibuang, antar-paragraf diberi spasi). */
  public function deskripsiTeks(): string
  {
    $html = preg_replace('~<br\s*/?>|</(p|li|h[1-6]|blockquote|div|pre)>~i', ' ', (string) $this->deskripsi);
    $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $teks));
  }

  /**
   * Deskripsi lengkap sebagai HTML: isi editor apa adanya (ditulis admin), atau teks lama dibungkus paragraf per baris
   * kosong dengan pindah baris dipertahankan.
   */
  public function deskripsiHtml(): string
  {
    $isi = trim((string) $this->deskripsi);

    if ($isi === '' || preg_match('~<(p|br|ul|ol|li|h[1-6]|strong|em|a|blockquote)\b~i', $isi)) {
      return $isi;
    }

    return collect(preg_split('/\R{2,}/', $isi))
      ->map(fn ($paragraf) => '<p>' . nl2br(e(trim($paragraf)), false) . '</p>')
      ->join('');
  }
}
