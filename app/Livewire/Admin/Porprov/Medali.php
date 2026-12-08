<?php

namespace App\Livewire\Admin\Porprov;

use App\Livewire\Admin\Komponen;
use App\Models\Pengaturan;
use App\Models\PorprovKontingen;
use App\Support\Porprov;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Validation\Rule;

/**
 * Perolehan medali 16 kontingen (diisi lewat migrasi; tidak ditambah/dihapus di sini). Petugas mengetik angka langsung
 * di tabel, lalu menekan Simpan di bilah yang menempel di dasar layar (atau Enter); semua angka yang diubah tersimpan
 * sekaligus. Sebelumnya tiap sel tersimpan otomatis; diganti tombol Simpan atas permintaan (Des 2026). Kendari di atas,
 * sisanya urut nama supaya baris tidak berpindah saat angka diubah; peringkat di web dihitung otomatis
 * (App\Support\Porprov). Angka Kota Kendari hanya tampil: jumlah medali per cabor (MedaliCabor), permintaan Kabid
 * Kominfo (Des 2026). Pengaturan Porprov (jendela): tampil di beranda, status klasemen, dan centang "Tampilkan kab/kota
 * selain Kota Kendari" (Des 2026) untuk menyembunyikan angka kab/kota lain dari web selama rekapnya belum diperbarui;
 * angkanya tetap tersimpan dan tetap bisa diubah di sini.
 */
class Medali extends Komponen
{
  use IsianMedali;

  public const KOLOM = ['emas' => 'Emas', 'perak' => 'Perak', 'perunggu' => 'Perunggu'];

  protected string $kunciPanel = 'porprov';

  public bool $pengaturanTerbuka = false;

  public string $porprov_tampil_beranda = '1';

  public string $porprov_status = 'sementara';

  public bool $porprov_tampil_kontingen_lain = true;

  public function mount(): void
  {
    $this->muatMedali();
  }

  /** Simpan semua sel yang berubah. Ada satu isian salah: tidak ada yang disimpan, sel salah ditandai. */
  public function simpan(): void
  {
    $ubah = $this->perubahanMedali();
    if (! $ubah) {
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

  /** Kab/kota selain Kendari; angka Kendari tidak masuk isian, jadi tidak bisa ditimpa dari halaman ini. */
  private function muatMedali(): void
  {
    $this->asli = PorprovKontingen::query()
      ->where('slug', '!=', Porprov::SLUG_KENDARI)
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
    $this->porprov_tampil_kontingen_lain = (string) ($nilai['porprov_tampil_kontingen_lain'] ?? '1') === '1';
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
      'porprov_tampil_kontingen_lain' => ['boolean'],
    ], [], ['porprov_tampil_beranda' => 'tampil di beranda', 'porprov_status' => 'status klasemen', 'porprov_tampil_kontingen_lain' => 'tampilkan kab/kota lain']);

    foreach (Porprov::PENGATURAN as $slug => $label) {
      // Kolom value NOT NULL, jadi jangan pernah simpan null; centang disimpan '1'/'0'.
      $nilai = is_bool($this->{$slug}) ? ($this->{$slug} ? '1' : '0') : (string) $this->{$slug};
      Pengaturan::updateOrCreate(['slug' => $slug], ['label' => $label, 'value' => $nilai]);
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
