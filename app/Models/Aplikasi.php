<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Aplikasi layanan (halaman Aplikasi Layanan dan Akses Cepat beranda). `urutan` selalu 1..N (Concerns\Berurutan); diatur
 * admin lewat seret-lepas atau isian urutan. Beranda menampilkan MAKS_BERANDA aplikasi teratas. Kolom lama
 * `tampil_beranda` tidak dipakai lagi.
 */
class Aplikasi extends Model
{
  use Berurutan;

  /** Jumlah aplikasi teratas (menurut urutan) yang tampil di Akses Cepat beranda. */
  public const MAKS_BERANDA = 12;

  /** Panjang maksimal deskripsi singkat di kartu aplikasi (±2 baris di beranda dan halaman Aplikasi Layanan). */
  public const MAKS_KETERANGAN = 60;

  protected $table = 'aplikasi';
  protected $guarded = [''];

  public $timestamps = false;

  protected $casts = [
    'urutan' => 'integer',
  ];

  /** Akses Cepat beranda: aplikasi teratas menurut urutan. */
  public static function beranda(): Collection
  {
    return static::orderBy('urutan')->orderBy('id')->limit(self::MAKS_BERANDA)->get();
  }

  /** Domain portal ini; tautan aplikasi ke domain ini dibuka sebagai halaman internal. */
  private const DOMAIN_PORTAL = ['kendarikota.go.id'];

  /**
   * Tautan siap pakai. Nilai tanpa skema (mis. "simper.kendarikota.go.id") diberi https:// supaya tidak terbaca sebagai
   * alamat relatif portal ini (yang berakhir 404). Data di database tidak diubah.
   */
  public function tautan(): string
  {
    $link = trim((string) $this->link);
    if ($link === '') {
      return '#';
    }

    return preg_match('~^[a-z][a-z0-9+.-]*://~i', $link) ? $link : 'https://' . ltrim($link, '/');
  }

  /** Jalur relatif bila tautan menuju portal ini sendiri (mis. PPID), selain itu null (aplikasi luar, tab baru). */
  public function tautanInternal(): ?string
  {
    $bagian = parse_url($this->tautan());
    $host = preg_replace('/^www\./', '', strtolower($bagian['host'] ?? ''));
    $portal = array_filter([...self::DOMAIN_PORTAL, preg_replace('/^www\./', '', strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)))]);

    if ($host === '' || ! in_array($host, $portal, true)) {
      return null;
    }

    return ($bagian['path'] ?? '/') . (isset($bagian['query']) ? '?' . $bagian['query'] : '');
  }
}
