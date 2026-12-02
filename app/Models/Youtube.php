<?php

namespace App\Models;

use App\Support\InfoYoutube;
use App\Support\JudulYoutube;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Video kegiatan (YouTube). Beranda menampilkan MAKS_BERANDA video terbaru menurut tanggal unggah (scopeTerbaru); kolom
 * lama `tampil_beranda` (centang admin) tidak dipakai lagi. Video baru dari kanal resmi masuk otomatis
 * (App\Support\KanalYoutube); hapus lunak supaya video yang dihapus admin tidak dimasukkan lagi oleh sinkron itu.
 */
class Youtube extends Model
{
  use SoftDeletes;

  protected $table = 'youtube';
  protected $guarded = [''];

  public $timestamps = false;

  /** Jumlah video di seksi Video Kegiatan beranda. */
  public const MAKS_BERANDA = 5;

  protected function casts(): array
  {
    return ['tampil_beranda' => 'boolean', 'tanggal' => 'date'];
  }

  protected static function booted(): void
  {
    // Admin boleh menempel tautan YouTube utuh; yang disimpan ID videonya. Judul kosong diisi dari YouTube (oEmbed).
    // Tanggal unggah & deskripsi kosong diisi dari halaman YouTube, hanya saat video baru atau tautannya diganti
    // (bukan setiap simpan, mis. hanya judul yang diubah). Video lama: php artisan youtube:lengkapi.
    static::saving(function (Youtube $video) {
      $video->link = self::idDari((string) $video->link);
      if (blank($video->judul) && $video->link !== '') {
        $video->judul = JudulYoutube::ambil($video->link);
      }
      if ($video->link !== '' && (! $video->exists || $video->isDirty('link'))) {
        $video->lengkapiDariYoutube();
      }
    });
  }

  /** Isi tanggal unggah & deskripsi yang masih kosong dari YouTube. */
  public function lengkapiDariYoutube(): void
  {
    if ($this->tanggal && filled($this->deskripsi)) {
      return;
    }

    $info = InfoYoutube::ambil((string) $this->link);
    $this->tanggal ??= $info['tanggal'];
    if (blank($this->deskripsi)) {
      $this->deskripsi = $info['deskripsi'];
    }
  }

  /** Video beranda: MAKS_BERANDA video terbaru. */
  public static function beranda(): Collection
  {
    return static::query()->terbaru()->limit(self::MAKS_BERANDA)->get();
  }

  /** Terbaru dulu: tanggal unggah (kosong = paling akhir), lalu yang terakhir ditambahkan. */
  public function scopeTerbaru(Builder $query): void
  {
    $query->orderByDesc('tanggal')->orderByDesc('id');
  }

  /** ID video YouTube yang sah: 11 karakter huruf, angka, - atau _. */
  public static function idSah(string $id): bool
  {
    return (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', $id);
  }

  public function judulTampil(): string
  {
    return filled($this->judul) ? trim($this->judul) : 'Video kegiatan Pemerintah Kota Kendari';
  }

  /** ID video dari ID polos atau tautan youtube.com/watch?v=…, youtu.be/…, /embed/…, /shorts/…, /live/…. */
  public static function idDari(string $nilai): string
  {
    $nilai = trim($nilai);
    if (preg_match('~(?:v=|youtu\.be/|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})~', $nilai, $m)) {
      return $m[1];
    }

    return $nilai;
  }
}
