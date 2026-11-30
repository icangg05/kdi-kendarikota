<?php

namespace App\Livewire\Admin\Concerns;

/**
 * Seret-lepas urutan di tabel HalamanDaftar (wire:sort="geser" pada <tbody>, wire:sort:item pada baris, wire:sort:handle
 * pada pegangan ⠿). Modelnya memakai App\Models\Concerns\Berurutan. Kirim `bisaGeser` ke view (dataTampilan) untuk
 * menyembunyikan pegangan saat urutan tabel tidak sama dengan urutan tampil.
 */
trait GeserUrutan
{
  /** Seret-lepas hanya saat daftar tampil menurut urutan apa adanya (tanpa pencarian, saringan, atau urut kolom lain). */
  protected function bisaGeser(): bool
  {
    return ! $this->adaSaringanAktif() && in_array($this->urut, ['', 'urutan'], true) && $this->arah !== 'desc';
  }

  /** Pencarian (dan saringan di subkelas) mengecilkan daftar, sehingga posisi baris tidak sama dengan urutan. */
  protected function adaSaringanAktif(): bool
  {
    return trim($this->cari) !== '';
  }

  /**
   * $posisi = indeks baru (dari 0) di halaman tabel yang sedang tampil, jadi ditambah jumlah baris halaman-halaman
   * sebelumnya.
   */
  public function geser(int|string $id, int $posisi): void
  {
    if (! $this->bisaGeser()) {
      return;
    }

    $data = $this->query()->findOrFail($id);
    $data::tempatkan($data, ($this->getPage() - 1) * $this->perHalaman + $posisi + 1);
    $this->toast('“' . $this->namaData($data) . '” dipindah ke urutan ' . $data::posisi($data->fresh()) . '.');
  }
}
