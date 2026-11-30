<?php

namespace App\Livewire\Concerns;

use App\Support\TabelData;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use ReflectionClass;
use ReflectionProperty;

/**
 * Perilaku tabel data publik (Daftar Informasi PPID, IPKD): jumlah baris per halaman, urutan kolom, dan saringan rentang
 * tanggal; semuanya tersimpan di URL. Komponen menentukan kolom yang bisa diurutkan lewat kolomUrut() (kunci pertama =
 * urutan bawaan) dan memanggil terapkanTabel() pada kuerinya.
 *
 * Tombol Reset (hapusSaringan) muncul bila ada saringan aktif dan membersihkan semua properti ber-#[Url] komponen:
 * pencarian, saringan halaman (mis. perangkat daerah), rentang tanggal, dan urutan kolom; jumlah baris per halaman tetap.
 * Saringan yang bukan #[Url] (tahun di alamat Laporan Keuangan & IPKD) lewat saringanHalamanAktif()/resetSaringanHalaman().
 */
trait WithTabelData
{
  use WithPublicPagination;

  #[Url(as: 'per', except: '25')]
  public string $perHalaman = '25';

  #[Url(except: '')]
  public string $urut = '';

  #[Url(except: '')]
  public string $arah = '';

  /** Rentang tanggal (Y-m-d). */
  #[Url(except: '')]
  public string $dari = '';

  #[Url(except: '')]
  public string $sampai = '';

  /** @return array<string, array{0: string, 1: string}> kunci => [kolom database, arah bawaan] */
  abstract protected function kolomUrut(): array;

  /** @return list<string> properti yang dibersihkan tombol Reset */
  protected function propertiSaringan(): array
  {
    $url = array_filter((new ReflectionClass($this))->getProperties(ReflectionProperty::IS_PUBLIC), fn (ReflectionProperty $p) => $p->getAttributes(Url::class) !== []);

    return array_values(array_diff(array_map(fn (ReflectionProperty $p) => $p->getName(), $url), ['perHalaman']));
  }

  /** Saringan komponen yang bukan properti #[Url] (mis. tahun bukan tahun bawaan); ditimpa komponen. */
  protected function saringanHalamanAktif(): bool
  {
    return false;
  }

  /** Kembalikan saringan non-#[Url] ke bawaannya; ditimpa komponen. */
  protected function resetSaringanHalaman(): void
  {
  }

  /** Ada pencarian, saringan, atau urutan kolom aktif (tombol Reset ditampilkan)? */
  public function adaSaringan(): bool
  {
    if ($this->saringanHalamanAktif()) {
      return true;
    }

    $awal = (new ReflectionClass($this))->getDefaultProperties();

    foreach ($this->propertiSaringan() as $nama) {
      if ($this->{$nama} !== ($awal[$nama] ?? null)) {
        return true;
      }
    }

    return false;
  }

  /** Tombol Reset: bersihkan pencarian, saringan, rentang tanggal, dan urutan kolom, lalu kembali ke halaman 1. */
  public function hapusSaringan(): void
  {
    $this->reset($this->propertiSaringan());
    $this->resetSaringanHalaman();
    $this->resetPage();
  }

  public function updatedPerHalaman(): void
  {
    if (! in_array($this->perHalaman, TabelData::PER_HALAMAN, true)) {
      $this->perHalaman = '25';
    }
    $this->resetPage();
  }

  public function updatedDari(): void
  {
    $this->rapikanTanggal();
  }

  public function updatedSampai(): void
  {
    $this->rapikanTanggal();
  }

  public function urutkan(string $kolom): void
  {
    $daftar = $this->kolomUrut();
    if (! isset($daftar[$kolom])) {
      return;
    }
    if ($this->urutAktif() === $kolom) {
      $this->arah = $this->arahAktif() === 'asc' ? 'desc' : 'asc';
    } else {
      $this->urut = $kolom;
      $this->arah = $daftar[$kolom][1];
    }
    if ($this->urut === array_key_first($daftar) && $this->arah === $daftar[$this->urut][1]) {
      $this->reset('urut', 'arah');
    }
    $this->resetPage();
  }

  public function urutAktif(): string
  {
    return isset($this->kolomUrut()[$this->urut]) ? $this->urut : array_key_first($this->kolomUrut());
  }

  public function arahAktif(): string
  {
    return in_array($this->arah, ['asc', 'desc'], true) ? $this->arah : $this->kolomUrut()[$this->urutAktif()][1];
  }

  protected function perHalamanAngka(): int
  {
    return in_array($this->perHalaman, TabelData::PER_HALAMAN, true) ? (int) $this->perHalaman : 25;
  }

  /** Saring rentang tanggal pada `$kolomTanggal`. */
  protected function saringTanggal(Builder $kueri, string $kolomTanggal): Builder
  {
    [$dari, $sampai] = [self::tanggalSah($this->dari), self::tanggalSah($this->sampai)];

    return $kueri
      ->when($dari, fn ($q) => $q->whereDate($kolomTanggal, '>=', $dari))
      ->when($sampai, fn ($q) => $q->whereDate($kolomTanggal, '<=', $sampai));
  }

  /** Urutan aktif (id sebagai pemutus seri). */
  protected function urutkanKueri(Builder $kueri): Builder
  {
    [$kolom] = $this->kolomUrut()[$this->urutAktif()];

    return $kueri->orderBy($kolom, $this->arahAktif())->orderBy('id', $this->arahAktif());
  }

  protected function saringanTanggalAktif(): bool
  {
    return self::tanggalSah($this->dari) !== null || self::tanggalSah($this->sampai) !== null;
  }

  /** Keterangan rentang untuk ringkasan, mis. "1 Jan 2025 – 31 Mar 2025". */
  protected function keteranganTanggal(): ?string
  {
    $f = fn (?string $t) => $t ? Carbon::parse($t)->locale('id')->translatedFormat('j M Y') : null;
    [$dari, $sampai] = [$f(self::tanggalSah($this->dari)), $f(self::tanggalSah($this->sampai))];

    return match (true) {
      $dari && $sampai => "$dari – $sampai",
      (bool) $dari     => "sejak $dari",
      (bool) $sampai   => "sampai $sampai",
      default          => null,
    };
  }

  private function rapikanTanggal(): void
  {
    $this->dari = self::tanggalSah($this->dari) ?? '';
    $this->sampai = self::tanggalSah($this->sampai) ?? '';
    if ($this->dari !== '' && $this->sampai !== '' && $this->dari > $this->sampai) {
      [$this->dari, $this->sampai] = [$this->sampai, $this->dari];
    }
    $this->resetPage();
  }

  private static function tanggalSah(?string $t): ?string
  {
    if (! $t || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) {
      return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $t));

    return checkdate($m, $d, $y) ? $t : null;
  }
}
