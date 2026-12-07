<?php

namespace App\Livewire\Admin\Porprov;

use Livewire\Attributes\Locked;

/**
 * Tabel isian medali (emas, perak, perunggu) yang disimpan sekaligus lewat tombol Simpan: perolehan kab/kota (Medali)
 * dan medali Kota Kendari per cabor (MedaliCabor). Kelas pemakai mengisi $asli dan $medali di muatMedali().
 */
trait IsianMedali
{
  /** Isian tabel [id baris => [emas, perak, perunggu]] berupa teks; terkirim ke server saat Simpan (wire:model). */
  public array $medali = [];

  /**
   * Angka tersimpan saat tabel dimuat. Pembanding perubahan: Simpan hanya menulis sel yang diubah petugas ini, jadi
   * angka yang sementara itu diubah petugas lain di sel lain tidak tertimpa.
   */
  #[Locked]
  public array $asli = [];

  abstract private function muatMedali(): void;

  /** Buang isian yang belum disimpan dan muat ulang angka terbaru dari database. */
  public function batalkan(): void
  {
    $this->resetErrorBag();
    $this->muatMedali();
  }

  /**
   * Sel yang diubah [id => [kolom => angka]] (dikosongkan = 0). Ada satu isian salah: null, sel salah ditandai dan
   * petugas diberi tahu; tidak ada yang berubah: [] dengan pemberitahuan.
   */
  private function perubahanMedali(): ?array
  {
    $this->resetErrorBag();
    $ubah = [];

    foreach ($this->asli as $id => $baris) {
      foreach (array_keys(Medali::KOLOM) as $kolom) {
        $nilai = $this->medali[$id][$kolom] ?? '';
        $teks = is_scalar($nilai) ? trim((string) $nilai) : '-';

        if ($teks !== '' && ! preg_match('/^\d{1,3}$/', $teks)) {
          $this->addError("medali.$id.$kolom", 'Isi angka bulat 0–999.');

          continue;
        }

        $angka = (int) $teks;
        if ($angka !== (int) $baris[$kolom]) {
          $ubah[$id][$kolom] = $angka;
        }
      }
    }

    if ($this->getErrorBag()->isNotEmpty()) {
      $this->toast('Belum disimpan: ada isian yang bukan angka 0–999 (ditandai merah).', 'galat');

      return null;
    }

    if ($ubah === []) {
      $this->toast('Tidak ada angka yang berubah.');
    }

    return $ubah;
  }
}
