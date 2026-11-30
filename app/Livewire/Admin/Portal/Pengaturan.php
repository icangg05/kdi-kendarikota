<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Komponen;
use App\Models\Pengaturan as Model;
use App\Support\BatasUnggah;
use App\Support\KontakDarurat;
use Illuminate\Validation\Rule;

/**
 * Pengaturan situs: kontak dinas, media sosial, alamat, teks berjalan, kontak darurat (tombol merah di situs publik),
 * dan batas ukuran unggahan gambar/berkas (App\Support\BatasUnggah).
 * Kontak darurat disimpan sebagai JSON berurutan; dikosongkan semua = kembali ke daftar nomor nasional bawaan.
 */
class Pengaturan extends Komponen
{
  private const KOLOM = ['no_hp_dinas', 'ig', 'fb', 'yt', 'alamat', 'teks_berjalan'];

  public array $isian = [];

  /** @var list<array{nama:string, nomor:string, keterangan:?string, ikon:string}> */
  public array $kontak = [];

  /** Batas unggahan dalam MB: [BatasUnggah::GAMBAR => int, BatasUnggah::BERKAS => int]. */
  public array $batas = [];

  public function mount(): void
  {
    $this->batas = [BatasUnggah::GAMBAR => BatasUnggah::gambarMb(), BatasUnggah::BERKAS => BatasUnggah::berkasMb()];
    $tersimpan = Model::whereIn('slug', self::KOLOM)->pluck('value', 'slug');
    $this->isian = collect(self::KOLOM)->mapWithKeys(fn ($k) => [$k => (string) ($tersimpan[$k] ?? '')])->all();
    $this->kontak = array_map(fn ($k) => [
      'nama' => (string) ($k['nama'] ?? ''),
      'nomor' => (string) ($k['nomor'] ?? ''),
      'keterangan' => (string) ($k['keterangan'] ?? ''),
      'ikon' => (string) ($k['ikon'] ?? 'telepon'),
    ], KontakDarurat::daftar());
  }

  public function tambahKontak(): void
  {
    $this->kontak[] = ['nama' => '', 'nomor' => '', 'keterangan' => '', 'ikon' => 'telepon'];
  }

  public function hapusKontak(int $i): void
  {
    unset($this->kontak[$i]);
    $this->kontak = array_values($this->kontak);
  }

  public function pindahKontak(int $i, int $arah): void
  {
    $j = $i + ($arah < 0 ? -1 : 1);

    if (isset($this->kontak[$i], $this->kontak[$j])) {
      [$this->kontak[$i], $this->kontak[$j]] = [$this->kontak[$j], $this->kontak[$i]];
    }
  }

  public function simpan(): void
  {
    $this->validate([
      'isian.no_hp_dinas' => ['nullable', 'string', 'max:255'],
      'isian.ig' => ['nullable', 'string', 'max:255'],
      'isian.fb' => ['nullable', 'string', 'max:255'],
      'isian.yt' => ['nullable', 'string', 'max:255'],
      'isian.alamat' => ['nullable', 'string'],
      'isian.teks_berjalan' => ['nullable', 'string'],
      'kontak.*.nama' => ['required', 'string', 'max:60'],
      'kontak.*.nomor' => ['required', 'string', 'max:40'],
      'kontak.*.keterangan' => ['nullable', 'string', 'max:80'],
      'kontak.*.ikon' => ['required', Rule::in(array_keys(KontakDarurat::LABEL_IKON))],
      'batas.' . BatasUnggah::GAMBAR => ['required', 'integer', 'min:1', 'max:' . BatasUnggah::PLAFON_GAMBAR_MB],
      'batas.' . BatasUnggah::BERKAS => ['required', 'integer', 'min:1', 'max:' . BatasUnggah::plafonBerkasMb()],
    ], [], [
      'isian.no_hp_dinas' => 'nomor HP dinas',
      'isian.teks_berjalan' => 'teks berjalan',
      'kontak.*.nama' => 'nama layanan',
      'kontak.*.nomor' => 'nomor telepon',
      'kontak.*.keterangan' => 'keterangan',
      'kontak.*.ikon' => 'ikon',
      'batas.' . BatasUnggah::GAMBAR => 'maksimal ukuran gambar',
      'batas.' . BatasUnggah::BERKAS => 'maksimal ukuran berkas',
    ]);

    foreach (self::KOLOM as $slug) {
      Model::where('slug', $slug)->update(['value' => (string) ($this->isian[$slug] ?? '')]);
    }

    Model::updateOrCreate(
      ['slug' => 'kontak_darurat'],
      ['label' => 'Kontak Darurat', 'value' => json_encode(array_map(fn ($k) => [
        'nama' => trim($k['nama']),
        'nomor' => trim($k['nomor']),
        'keterangan' => filled($k['keterangan']) ? trim($k['keterangan']) : null,
        'ikon' => $k['ikon'],
      ], array_values($this->kontak)), JSON_UNESCAPED_UNICODE)],
    );

    foreach (BatasUnggah::LABEL as $slug => $label) {
      Model::updateOrCreate(['slug' => $slug], ['label' => $label, 'value' => (string) (int) $this->batas[$slug]]);
    }

    $this->toast('Pengaturan berhasil diperbarui.');
  }

  public function render()
  {
    return view('livewire.admin.portal.pengaturan', [
      'ikon' => KontakDarurat::LABEL_IKON,
      'plafonGambar' => BatasUnggah::PLAFON_GAMBAR_MB,
      'plafonBerkas' => BatasUnggah::plafonBerkasMb(),
    ])->title('Pengaturan');
  }
}
