<?php

namespace App\Livewire\Admin\Porprov;

use App\Livewire\Admin\Komponen;
use App\Models\Pengaturan;
use App\Models\PorprovKontingen;
use App\Support\Porprov;
use Illuminate\Support\Once;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Perolehan medali 17 kontingen (diisi lewat migrasi; tidak ditambah/dihapus di sini). Petugas mengetik angka langsung
 * di tabel: tersimpan saat Enter/Tab/pindah kolom. Kendari di atas, sisanya urut nama supaya baris tidak berpindah saat
 * angka diubah; peringkat di web dihitung otomatis (App\Support\Porprov).
 */
class Medali extends Komponen
{
  public const KOLOM = ['emas' => 'Emas', 'perak' => 'Perak', 'perunggu' => 'Perunggu'];

  protected string $kunciPanel = 'porprov';

  #[Locked]
  public ?string $terakhir = null;

  public bool $pengaturanTerbuka = false;

  public string $porprov_tampil_beranda = '1';

  public string $porprov_status = 'sementara';

  /** Simpan satu sel medali. Mengembalikan angka tersimpan, atau null bila isian ditolak. */
  public function ubahMedali(int $id, string $kolom, mixed $nilai): ?int
  {
    abort_unless(array_key_exists($kolom, self::KOLOM), 422);
    $kontingen = PorprovKontingen::findOrFail($id);
    $teks = trim((string) $nilai);
    $this->resetErrorBag("medali.$id.$kolom");

    if ($teks !== '' && ! preg_match('/^\d{1,3}$/', $teks)) {
      $this->addError("medali.$id.$kolom", 'Isi angka bulat 0–999.');

      return null;
    }

    $angka = (int) $teks; // dikosongkan = 0
    $kontingen->update([$kolom => $angka]);
    Once::flush(); // peringkat & total dihitung ulang saat tabel dirender
    $this->terakhir = "$id.$kolom";

    return $angka;
  }

  public function bukaPengaturan(): void
  {
    $nilai = Pengaturan::whereIn('slug', array_keys(Porprov::PENGATURAN))->pluck('value', 'slug');
    $this->porprov_tampil_beranda = (string) ($nilai['porprov_tampil_beranda'] ?? '1');
    $this->porprov_status = (string) ($nilai['porprov_status'] ?? 'sementara');
    $this->resetValidation();
    $this->pengaturanTerbuka = true;
  }

  public function tutupPengaturan(): void
  {
    $this->pengaturanTerbuka = false;
  }

  public function simpanPengaturan(): void
  {
    $this->validate([
      'porprov_tampil_beranda' => ['required', Rule::in(['1', '0'])],
      'porprov_status' => ['required', Rule::in(['sementara', 'akhir'])],
    ], [], ['porprov_tampil_beranda' => 'tampil di beranda', 'porprov_status' => 'status klasemen']);

    foreach (Porprov::PENGATURAN as $slug => $label) {
      // Kolom value NOT NULL, jadi jangan pernah simpan null.
      Pengaturan::updateOrCreate(['slug' => $slug], ['label' => $label, 'value' => (string) $this->{$slug}]);
    }

    $this->pengaturanTerbuka = false;
    $this->toast('Pengaturan Porprov disimpan.');
  }

  public function render()
  {
    $kontingen = PorprovKontingen::query()
      ->orderByRaw('slug = ? desc', [Porprov::SLUG_KENDARI])
      ->orderBy('nama')
      ->get();

    return view('livewire.admin.porprov.medali', [
      'kontingen' => $kontingen,
      'peringkat' => Porprov::peringkatPerId(),
      'ringkasan' => Porprov::ringkasan(),
      'jumlah' => collect(self::KOLOM)->keys()->mapWithKeys(fn ($k) => [$k => $kontingen->sum($k)]),
    ])->title('Perolehan medali');
  }
}
