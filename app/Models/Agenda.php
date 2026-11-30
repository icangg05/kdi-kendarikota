<?php

namespace App\Models;

use App\Models\Concerns\DeskripsiEditor;
use App\Support\Porprov;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;

/**
 * Agenda kegiatan Pemkot. `deskripsi` berupa HTML dari editor teks admin; data lama berupa teks biasa (lihat
 * DeskripsiEditor: deskripsiTeks() untuk kutipan/kalender, deskripsiHtml() untuk modal detail agenda).
 */
class Agenda extends Model
{
  use DeskripsiEditor;

  /** Panjang maksimum lokasi (kolom varchar(90)). */
  public const MAKS_LOKASI = 90;

  protected $table = 'agenda';
  protected $guarded = [''];

  public $timestamps = false;

  protected function casts(): array
  {
    return ['tanggal' => 'date'];
  }

  /** Tautan "Simpan ke Google Calendar": acara sehari penuh (jam kegiatan tidak dicatat). */
  public function tautanKalender(): string
  {
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
      'action'   => 'TEMPLATE',
      'text'     => Teks::judul($this->nama),
      'dates'    => $this->tanggal->format('Ymd') . '/' . $this->tanggal->copy()->addDay()->format('Ymd'),
      'details'  => trim(Teks::kalimat($this->deskripsiTeks()) . "\n\n" . url('/event/agenda')),
      'location' => Teks::judul($this->lokasi),
      'ctz'      => Porprov::TZ,
    ]);
  }

  /** Pencarian tempat kegiatan di Google Maps (lokasi agenda berupa teks, tanpa koordinat). */
  public function tautanPeta(): string
  {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(Teks::judul($this->lokasi) . ', Sulawesi Tenggara');
  }
}
