<?php

namespace App\Models;

use App\Models\Concerns\KodeSamaran;
use App\Support\Gambar;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;

/**
 * Twibbon: `img` versi terkompres (WebP) untuk kartu dan daftar, `img_hd` berkas asli tanpa kompres untuk generator
 * (data lama tanpa `img_hd`: `img`-nya memang PNG asli). Paling banyak MAKS_BERANDA yang dicentang tampil di beranda;
 * tidak ada yang dicentang = tidak ada twibbon di beranda.
 */
class Twibbon extends Model
{
  use KodeSamaran;

  public const MAKS_BERANDA = 4;

  protected $table = 'twibbon';
  protected $guarded = [''];

  public $timestamps = false;

  protected $casts = [
    'tampil_beranda' => 'boolean',
  ];

  /** Twibbon yang dicentang untuk beranda (terbaru dulu, paling banyak MAKS_BERANDA). */
  public static function beranda(): \Illuminate\Database\Eloquent\Collection
  {
    return static::where('tampil_beranda', true)->orderByDesc('id')->limit(self::MAKS_BERANDA)->get();
  }

  /** Berkas bingkai untuk generator: versi HD bila ada di disk, selain itu `img` (data lama = PNG asli). */
  public function bingkaiHd(): ?string
  {
    return collect([$this->img_hd, $this->img])->first(fn ($path) => Gambar::ada($path));
  }

  /** URL relatif bingkai HD (se-origin supaya kanvas generator tidak tercemar); null bila berkasnya tidak ada. */
  public function urlBingkaiHd(): ?string
  {
    $path = $this->bingkaiHd();

    return $path ? '/storage/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/')))) : null;
  }

  /** Bingkai bisa dipakai generator: berkasnya benar-benar ada di disk public. */
  public function bingkaiTersedia(): bool
  {
    return $this->bingkaiHd() !== null;
  }

  /** Tagar dari deskripsi (mis. "#iduladha2024"), urut kemunculan, tanpa duplikat. */
  public function tagar(): array
  {
    preg_match_all('/#[\p{L}\p{N}_]+/u', html_entity_decode(strip_tags((string) $this->deskripsi)), $m);

    return array_values(array_unique($m[0]));
  }

  /** Deskripsi sebagai teks biasa (tanpa HTML), untuk panel generator. */
  public function deskripsiTeks(): string
  {
    return Teks::rapi(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $this->deskripsi))));
  }

  /** Tagline rapi: tanpa tanda kutip/karakter rusak dari data lama; kosong bila "-" atau tidak diisi. */
  public function taglineRapi(): string
  {
    $teks = trim(str_replace("\u{FFFD}", '', (string) $this->slogan), " \t\n\r\"'“”");

    return in_array($teks, ['', '-'], true) ? '' : Teks::rapi($teks);
  }

  /** Data satu bingkai untuk kartu & generator (Alpine "pembuatTwibbon"). URL bingkai relatif agar se-origin (kanvas tidak tercemar). */
  public function dataGenerator(): array
  {
    $tagar = $this->tagar();
    $bingkai = $this->urlBingkaiHd();

    return [
      'kode'      => $this->kodeSamaran(),
      'judul'     => trim((string) $this->title) ?: 'Twibbon Kota Kendari',
      'tersedia'  => $bingkai !== null,
      // Generator memakai versi HD supaya hasil unduhan tajam; kartu memakai versi kecil dari `img`.
      'bingkai'   => $bingkai,
      'deskripsi' => $this->deskripsiTeks(),
      'tagar'     => $tagar,
      'tagarTeks' => implode(' ', $tagar),
      'tagline'   => $this->taglineRapi(),
    ];
  }
}
