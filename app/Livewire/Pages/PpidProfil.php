<?php

namespace App\Livewire\Pages;

use App\Models\PPID as ModelPPID;
use Livewire\Component;

/**
 * Profil PPID: bagian-bagian dari tabel `ppid` (gambaran singkat, visi & misi, profil, struktur, maklumat, tugas &
 * wewenang; isi editor admin + lampiran PDF) sebagai satu halaman bacaan berjangkar (#bagian-{id}).
 */
class PpidProfil extends Component
{
  public function render()
  {
    $bagian = ModelPPID::orderBy('id')->get()->map(fn (ModelPPID $p) => [
      'id'       => $p->id,
      'judul'    => trim((string) $p->label),
      // Gambar dari editor dimuat malas supaya halaman ringan di data seluler.
      'isi'      => str_replace('<img ', '<img loading="lazy" decoding="async" ', (string) $p->konten),
      'kosong'   => in_array(trim(html_entity_decode(strip_tags((string) $p->konten)), " \u{A0}\t\n\r-"), ['', '-'], true),
      'lampiran' => $p->lampiran,
    ]);

    return view('livewire.pages.ppid-profil', ['bagian' => $bagian])
      ->title('Profil PPID · Pemerintah Kota Kendari')
      ->layoutData(['description' => 'Profil, visi dan misi, struktur, maklumat pelayanan, serta tugas dan wewenang PPID Pemerintah Kota Kendari.']);
  }
}
