<?php

namespace App\Support;

/** Konstanta tabel data publik (lihat App\Livewire\Concerns\WithTabelData dan <x-tabel.bilah>). */
final class TabelData
{
  /** Pilihan "Baris per halaman"; nilai string karena terikat ke <select>. */
  public const PER_HALAMAN = ['10', '25', '50', '100'];

  public const PER_HALAMAN_BAWAAN = '25';
}
