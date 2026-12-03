<?php

namespace App\Livewire\Admin\Porprov;

use App\Livewire\Admin\Komponen;
use App\Models\Pengaturan;
use App\Models\PorprovKontingen;
use App\Support\Porprov;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Perolehan medali 17 kontingen (diisi lewat migrasi; tidak ditambah/dihapus di sini). Petugas mengetik angka langsung
 * di tabel, lalu menekan Simpan di bilah yang menempel di dasar layar (atau Enter); semua angka yang diubah tersimpan
 * sekaligus. Sebelumnya tiap sel tersimpan otomatis; diganti tombol Simpan atas permintaan (Des 2026). Kendari di atas,
 * sisanya urut nama supaya baris tidak berpindah saat angka diubah; peringkat di web dihitung otomatis
 * (App\Support\Porprov).
 */
class Medali extends Komponen
{
  public const KOLOM = ['emas' => 'Emas', 'perak' => 'Perak', 'perunggu' => 'Perunggu'];

  protected string $kunciPanel = 'porprov';

  /** Isian tabel [id kontingen => [emas, perak, perunggu]] berupa teks; terkirim ke server saat Simpan (wire:model). */
  public array $medali = [];

  /**
   * Angka tersimpan saat tabel dimuat. Pembanding perubahan: Simpan hanya menulis sel yang diubah petugas ini, jadi
   * angka yang sementara itu diubah petugas lain di sel lain tidak tertimpa.
   */
  #[Locked]
  public array $asli = [];

  public bool $pengaturanTerbuka = false;

  public string $porprov_tampil_beranda = '1';

  public string $porprov_status = 'sementara';

  public function mount(): void
  {
    $this->muatMedali();
  }

  /** Simpan semua sel yang berubah. Ada satu isian salah: tidak ada yang disimpan, sel salah ditandai. */
  public function simpan(): void
  {
    $this->resetErrorBag();
    $ubah = [];

    foreach ($this->asli as $id => $baris) {
      foreach (array_keys(self::KOLOM) as $kolom) {
        $nilai = $this->medali[$id][$kolom] ?? '';
        $teks = is_scalar($nilai) ? trim((string) $nilai) : '-';

        if ($teks !== '' && ! preg_match('/^\d{1,3}$/', $teks)) {
          $this->addError("medali.$id.$kolom", 'Isi angka bulat 0–999.');

          continue;
        }

        $angka = (int) $teks; // dikosongkan = 0
        if ($angka !== (int) $baris[$kolom]) {
          $ubah[$id][$kolom] = $angka;
        }
      }
    }

    if ($this->getErrorBag()->isNotEmpty()) {
      $this->toast('Belum disimpan: ada isian yang bukan angka 0–999 (ditandai merah).', 'galat');

      return;
    }

    if ($ubah === []) {
      $this->toast('Tidak ada angka yang berubah.');

      return;
    }

    DB::transaction(function () use ($ubah) {
      foreach (PorprovKontingen::whereKey(array_keys($ubah))->get() as $kontingen) {
        $kontingen->update($ubah[$kontingen->id]);
      }
    });
    Once::flush(); // peringkat & total dihitung ulang saat tabel dirender
    $this->muatMedali();
    $this->toast(array_sum(array_map('count', $ubah)) . ' angka medali disimpan.');
  }

  /** Buang isian yang belum disimpan dan muat ulang angka terbaru dari database. */
  public function batalkan(): void
  {
    $this->resetErrorBag();
    $this->muatMedali();
  }

  private function muatMedali(): void
  {
    $this->asli = PorprovKontingen::query()
      ->get(['id', ...array_keys(self::KOLOM)])
      ->mapWithKeys(fn (PorprovKontingen $k) => [$k->id => $k->only(array_keys(self::KOLOM))])
      ->all();
    $this->medali = array_map(fn (array $baris) => array_map('strval', $baris), $this->asli);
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
