<?php

namespace App\Models;

use App\Models\Concerns\DeskripsiEditor;
use App\Support\Tautan;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengumuman resmi perangkat daerah: judul, sumber, tautan dokumen, gambar, dan `deskripsi` opsional berupa HTML dari
 * editor teks admin (lihat DeskripsiEditor; isi lengkap tampil di modal "Detail pengumuman").
 */
class Pengumuman extends Model
{
  use DeskripsiEditor;

  /** Panjang maksimum judul dan sumber (kolom varchar(90)). */
  public const MAKS_JUDUL = 90;

  protected $table = 'pengumuman';
  protected $guarded = [''];

  public $timestamps = false;

  protected function casts(): array
  {
    return ['tanggal' => 'datetime'];
  }

  /** URL dokumen yang bisa dibuka (App\Support\Tautan::dokumen). */
  public function tautanDokumen(): ?string
  {
    return Tautan::dokumen($this->link);
  }

  /** Tujuan tautan untuk keterangan: "Google Drive", "PDF", nama situs (App\Support\Tautan::jenis). */
  public function jenisDokumen(): string
  {
    return Tautan::jenis($this->tautanDokumen());
  }
}
