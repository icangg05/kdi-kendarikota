<?php

namespace App\Models;

use App\Support\Gambar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Popup beranda (kelola di /admin/popup). Hanya satu yang aktif: menyimpan popup aktif menonaktifkan yang lain.
 * `tautan` boleh alamat di situs ini ("/porprov2026") atau tautan lengkap http(s).
 */
class Popup extends Model
{
  protected $table = 'popup';

  protected $guarded = [];

  /**
   * Setelah muncul, popup istirahat sekian menit di tab itu: dimuat ulang atau kembali ke beranda lewat menu tidak
   * memunculkannya lagi sebelum jeda habis. Tab/jendela baru (termasuk incognito) langsung memunculkannya.
   * Lihat Alpine "popupBeranda" (resources/js/app.js).
   */
  public const JEDA_MENIT = 10;

  protected function casts(): array
  {
    return ['aktif' => 'boolean'];
  }

  protected static function booted(): void
  {
    static::saved(function (Popup $popup) {
      if ($popup->aktif) {
        static::whereKeyNot($popup->getKey())->where('aktif', true)->update(['aktif' => false]);
      }
    });

    static::updating(function (Popup $popup) {
      if ($popup->isDirty('gambar') && $lama = $popup->getOriginal('gambar')) {
        Storage::disk('public')->delete($lama);
      }
    });

    static::deleted(function (Popup $popup) {
      if (filled($popup->gambar)) {
        Storage::disk('public')->delete($popup->gambar);
      }
    });
  }

  /** Popup yang tampil di beranda: yang aktif dan berkas gambarnya ada; null bila tidak ada. */
  public static function beranda(): ?self
  {
    $popup = static::where('aktif', true)->latest('updated_at')->first();

    return $popup && Gambar::ada($popup->gambar) ? $popup : null;
  }

  /** Tautan ke situs lain (dibuka di tab baru)? */
  public function tautanLuar(): bool
  {
    $host = parse_url((string) $this->tautan, PHP_URL_HOST);

    return filled($host) && strcasecmp($host, (string) request()->getHost()) !== 0;
  }

  /** Versi popup untuk penanda "sudah dilihat" di peramban: berubah bila admin menyunting popup. */
  public function versi(): string
  {
    return $this->getKey() . '-' . $this->updated_at?->timestamp;
  }
}
