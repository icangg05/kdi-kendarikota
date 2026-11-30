<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pesan warga dari form kontak beranda (App\Livewire\FormKontak); dibaca admin di /admin/pesan. */
class PesanKontak extends Model
{
  /**
   * Pilihan subjek di form kontak (kunci => teks yang disimpan). Kunci LAINNYA = subjek ditulis sendiri oleh pengirim.
   */
  public const SUBJEK = [
    'layanan' => 'Pertanyaan seputar layanan publik',
    'saran' => 'Saran dan masukan',
    'keluhan' => 'Keluhan atas layanan',
    'portal' => 'Kendala atau kesalahan di portal ini',
    'data' => 'Permintaan data dan informasi',
    'liputan' => 'Undangan liputan atau publikasi kegiatan',
    'kerja-sama' => 'Kerja sama dan kemitraan',
  ];

  public const LAINNYA = 'lainnya';

  protected $table = 'pesan_kontak';

  protected $guarded = [];

  protected function casts(): array
  {
    return ['dibaca_pada' => 'datetime'];
  }

  public static function belumDibaca(): int
  {
    return static::whereNull('dibaca_pada')->count();
  }
}
