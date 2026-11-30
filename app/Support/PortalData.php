<?php

namespace App\Support;

use App\Models\Aplikasi;
use App\Models\Direktori;
use App\Models\Pengaturan;
use App\Models\Slider;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Data bersama untuk tampilan publik (navbar, footer, hero halaman, dll).
 * Didaftarkan sebagai scoped service; setiap getter hanya menjalankan query satu kali per request.
 */
final class PortalData
{
  /** Akses Cepat: 12 aplikasi teratas menurut urutan yang diatur admin (seret-lepas atau isian urutan). */
  public function aplikasi(): Collection
  {
    return once(fn () => Aplikasi::beranda());
  }

  /** Kategori direktori menurut urutan yang diatur admin (navbar, beranda). */
  public function direktori(): Collection
  {
    return once(fn () => Direktori::menurutUrutan()->get());
  }

  /**
   * Kategori direktori beserta jumlah lokasinya, untuk pil halaman Direktori: menurut urutan admin, tetapi kategori
   * kosong (diredupkan) tetap di akhir; sortBy stabil, jadi urutan admin terjaga di dalam tiap kelompok.
   */
  public function direktoriDenganJumlah(): Collection
  {
    return once(fn () => Direktori::menurutUrutan()->withCount('lokasi')->get()->sortBy(fn ($d) => $d->lokasi_count > 0 ? 0 : 1, SORT_REGULAR)->values());
  }

  /** Entri Direktori untuk halaman Aplikasi Layanan (dropdown navbar & pil Direktori). */
  public const MENU_APLIKASI = ['title' => 'Aplikasi Layanan', 'href' => '/aplikasi', 'description' => 'Aplikasi dan situs layanan resmi Pemerintah Kota Kendari'];

  /**
   * Pil halaman Direktori (kategori lokasi, Aplikasi Layanan, detail lokasi): Aplikasi Layanan lebih dulu (tanpa angka),
   * lalu kategori lokasi beserta jumlahnya (direktoriDenganJumlah).
   */
  public function menuDirektori(): array
  {
    return [
      self::MENU_APLIKASI,
      ...$this->direktoriDenganJumlah()->map(fn ($d) => ['title' => $d->nama, 'href' => '/direktori/' . $d->slug, 'jumlah' => $d->lokasi_count])->all(),
    ];
  }

  public function heroPageImage(): ?Slider
  {
    return once(fn () => Slider::where('jenis_gambar', 'hero halaman')->first());
  }

  /** @return Collection<string, string|null> slug => value */
  public function pengaturan(): Collection
  {
    return once(fn () => Pengaturan::query()->pluck('value', 'slug'));
  }

  public function setelan(string $slug, ?string $bawaan = null): ?string
  {
    $nilai = $this->pengaturan()->get($slug);

    return filled($nilai) ? $nilai : $bawaan;
  }

  /** Hanya email, bukan seluruh baris user admin. */
  public function adminEmail(): ?string
  {
    return once(fn () => User::where('role', 'admin-kendarikota')->value('email'));
  }

  /** @return array{hariIni:?int, total:?int, online:?int} */
  public function analytics(): array
  {
    return once(fn () => StatistikPengunjung::ambil());
  }
}
