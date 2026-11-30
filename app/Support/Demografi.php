<?php

namespace App\Support;

use App\Models\Kecamatan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;

/**
 * Demografi Kota Kendari untuk peta beranda (components/beranda/demografi) dan halaman /profil/demografi: luas wilayah
 * per kecamatan/kelurahan dari tabelnya (kelola di /admin/demografi; hanya luas, supaya admin tidak mengisi banyak angka)
 * digabung batas wilayah SVG dari resources/data/peta-kendari.json (dibangun oleh database/data/bangun-peta-kendari.py).
 */
final class Demografi
{
  /**
   * Warna peta per indeks `warna` di peta-kendari.json (wilayah bertetangga tidak pernah sewarna). Nuansa navy terang
   * semua, jadi label tinta selalu terbaca; wilayah yang disorot memakai SOROT dengan label putih.
   */
  public const WARNA = ['#D6E3F2', '#A8C3E3', '#7FA6D3', '#C0D4EC'];

  public const SOROT = '#1A5590';

  /** @return array{sumber:string, viewBox:array, kecamatan:array, kelurahan:array} */
  public static function geometri(): array
  {
    static $data = null;

    return $data ??= json_decode(file_get_contents(resource_path('data/peta-kendari.json')), true);
  }

  public static function warna(?int $indeks): string
  {
    return self::WARNA[($indeks ?? 0) % count(self::WARNA)];
  }

  /** Sumber data luas (Pengaturan "demografi_sumber"). */
  public static function sumber(): ?string
  {
    return Pengaturan::where('slug', 'demografi_sumber')->value('value');
  }

  /** Kecamatan berurut kode, lengkap dengan jumlah kelurahan. */
  public static function kecamatan(): Collection
  {
    return Kecamatan::withCount('kelurahan')->orderBy('kode')->get();
  }

  /**
   * Data peta tingkat kota: satu entri per kecamatan (luas, porsi luas kota, jalur SVG, warna) dan ringkasan kota.
   *
   * @return array{viewBox:string, kecamatan:list<array>, ringkasan:array, sumber:?string}
   */
  public static function kota(): array
  {
    $geo = self::geometri();
    $daftar = self::kecamatan();
    $luasKota = (float) $daftar->sum('luas_km2');

    $kecamatan = $daftar->map(function (Kecamatan $k) use ($geo, $luasKota) {
      $g = $geo['kecamatan'][$k->kode] ?? null;

      return [
        'kode' => $k->kode,
        'nama' => $k->nama,
        'ibukota' => $k->ibukota,
        'luas' => $k->luas_km2,
        'porsi' => $luasKota > 0 && $k->luas_km2 ? $k->luas_km2 / $luasKota * 100 : null,
        'kelurahan' => $k->kelurahan_count,
        'warna' => $g['warna'] ?? 0,
        'd' => $g['d'] ?? '',
        'label' => $g['label'] ?? null,
      ];
    })->values();

    $terluas = $kecamatan->sortByDesc('luas')->first();

    return [
      'viewBox' => implode(' ', $geo['viewBox']),
      'kecamatan' => $kecamatan->all(),
      'ringkasan' => [
        'luas' => $luasKota,
        'kecamatan' => $daftar->count(),
        'kelurahan' => (int) $daftar->sum('kelurahan_count'),
        'terluas' => $terluas ? ['nama' => $terluas['nama'], 'luas' => $terluas['luas']] : null,
      ],
      'sumber' => self::sumber(),
    ];
  }

  public static function angka(int|float|null $n, int $desimal = 0): string
  {
    return $n === null ? '–' : number_format($n, $desimal, ',', '.');
  }
}
