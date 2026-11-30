<?php

namespace App\Models;

use App\Models\Concerns\KodeSamaran;
use App\Support\Gambar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Entri Laporan Keuangan (/laporan-keuangan; dikelola di /admin-ipkd/laporan-keuangan). Berkasnya unggahan sendiri
 * (`lampiran`) atau dokumen IPKD yang ditautkan (`dokumen_ipkd_id`): berkas IPKD tidak disalin, jadi bila admin
 * memperbarui dokumen IPKD itu, laporan keuangan ikut terbarui. Hanya berkas unggahan sendiri yang ikut terhapus di sini.
 */
class LaporanKeuangan extends Model
{
  use KodeSamaran;

  protected $table = 'laporan_keuangan';

  protected $guarded = ['id'];

  protected $casts = [
    'tgl_disahkan' => 'date',
    'tgl_publish'  => 'date',
  ];

  /** Jenis laporan: kunci => label. Urutan = urutan tampil di tabel publik (LKPD paling atas). */
  public const JENIS = [
    'lkpd'               => 'Laporan Keuangan Pemerintah Daerah (LKPD)',
    'opini-bpk'          => 'Opini / LHP BPK',
    'pertanggungjawaban' => 'Perda Pertanggungjawaban APBD',
    'apbd'               => 'APBD & Perubahan APBD',
    'lra'                => 'Laporan Realisasi Anggaran',
    'bumd'               => 'Laporan Keuangan BUMD',
    'lainnya'            => 'Lainnya',
  ];

  /** Label ringkas untuk kolom tabel & lencana. */
  public const JENIS_RINGKAS = [
    'lkpd'               => 'LKPD',
    'opini-bpk'          => 'Opini BPK',
    'pertanggungjawaban' => 'Pertanggungjawaban APBD',
    'apbd'               => 'APBD',
    'lra'                => 'Realisasi Anggaran',
    'bumd'               => 'Laporan Keuangan BUMD',
    'lainnya'            => 'Lainnya',
  ];

  protected static function booted(): void
  {
    // Berkas unggahan lama dihapus saat diganti/dikosongkan (mis. sumber pindah ke dokumen IPKD) dan saat entri dihapus.
    static::updating(function (LaporanKeuangan $data) {
      if ($data->isDirty('lampiran') && ($lama = $data->getOriginal('lampiran')) && ! str_starts_with($lama, 'http')) {
        Storage::disk('public')->delete($lama);
      }
    });

    static::deleting(function (LaporanKeuangan $data) {
      if ($data->lampiran && ! str_starts_with($data->lampiran, 'http')) {
        Storage::disk('public')->delete($data->lampiran);
      }
    });
  }

  /**
   * Tahun anggaran yang dibuka /laporan-keuangan: tahun terbaru yang punya LKPD (tahun yang lebih baru biasanya baru
   * berisi APBD), atau tahun terbesar bila belum ada LKPD sama sekali. '' bila tabel kosong.
   */
  public static function tahunBawaan(): string
  {
    return (string) (static::where('jenis', 'lkpd')->max('tahun_anggaran') ?: static::max('tahun_anggaran') ?: '');
  }

  /** Alamat tabel satu tahun; tahun bawaan memakai /laporan-keuangan supaya tautan yang dibagikan tetap satu. */
  public static function urlTahun(string $tahun, ?string $bawaan = null): string
  {
    return $tahun === '' || $tahun === ($bawaan ?? static::tahunBawaan()) ? route('laporan-keuangan') : route('laporan-keuangan', $tahun);
  }

  public function ipkd(): BelongsTo
  {
    return $this->belongsTo(DokumenIPKD::class, 'dokumen_ipkd_id');
  }

  /** Urutan jenis sesuai JENIS (LKPD dulu), lewat CASE supaya tidak bergantung pada fungsi khusus MySQL. */
  public function scopeUrutJenis(Builder $query, string $arah = 'asc'): Builder
  {
    $kasus = collect(array_keys(self::JENIS))->map(fn ($k, $i) => "WHEN '{$k}' THEN {$i}")->implode(' ');

    return $query->orderByRaw("CASE jenis {$kasus} ELSE 99 END " . ($arah === 'desc' ? 'desc' : 'asc'));
  }

  /** Path berkas efektif (disk public, atau tautan http): unggahan sendiri, atau lampiran dokumen IPKD yang ditautkan. */
  public function berkas(): ?string
  {
    return $this->lampiran ?: ($this->dokumen_ipkd_id ? $this->ipkd?->lampiran : null);
  }

  /** Berkas benar-benar tersedia (fisiknya ada di disk, atau tautan luar)? */
  public function berkasAda(): bool
  {
    $berkas = $this->berkas();

    return $berkas !== null && $berkas !== '' && (str_starts_with($berkas, 'http') || Gambar::ada($berkas));
  }

  public function labelJenis(): string
  {
    return self::JENIS[$this->jenis] ?? self::JENIS['lainnya'];
  }

  public function labelJenisRingkas(): string
  {
    return self::JENIS_RINGKAS[$this->jenis] ?? self::JENIS_RINGKAS['lainnya'];
  }
}
