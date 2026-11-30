<?php

namespace App\Livewire\Admin\Ipkd;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\DokumenIPKD;
use App\Models\LaporanKeuangan as Laporan;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

/**
 * Laporan Keuangan (/admin-ipkd/laporan-keuangan); tampil di /laporan-keuangan. Tiap entri mengambil berkas dari dokumen
 * IPKD (ditautkan, tidak disalin: dokumen IPKD diperbarui = laporan ikut terbarui) atau mengunggah berkas sendiri.
 * Memilih dokumen IPKD mengisi judul, tahun, dan tanggal dari dokumen itu; isian tetap bisa diubah. Satu dokumen IPKD
 * hanya untuk satu laporan: yang sudah ditautkan laporan lain tidak muncul di pilihan dan ditolak saat disimpan.
 */
class LaporanKeuangan extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $kunciPanel = 'ipkd';

  protected string $labelData = 'laporan keuangan';

  #[Url(as: 'tahun', except: '')]
  public string $saringTahun = '';

  #[Url(as: 'jenis', except: '')]
  public string $saringJenis = '';

  /** Saringan sumber berkas: "ipkd" (ditautkan ke dokumen IPKD) atau "unggah" (berkas sendiri). */
  #[Url(as: 'sumber', except: '')]
  public string $saringSumber = '';

  public const SUMBER = ['ipkd' => 'Dokumen IPKD', 'unggah' => 'Unggahan'];

  /** "ipkd" (ambil dari dokumen IPKD) atau "unggah" (berkas sendiri). */
  public string $sumber = 'ipkd';

  public string $dokumenIpkdId = '';

  public string $jenis = '';

  public string $judulLaporan = '';

  public string $tahun_anggaran = '';

  public string $tgl_disahkan = '';

  public string $tgl_publish = '';

  public string $keterangan = '';

  /** Berkas unggahan sendiri yang tersimpan (null bila sumbernya dokumen IPKD). */
  public ?string $lampiran = null;

  public $berkasBaru = null;

  protected function query(): Builder
  {
    return Laporan::query()->with('ipkd:id,lampiran,tahun_pelaporan')
      ->when($this->saringTahun !== '', fn ($q) => $q->where('tahun_anggaran', $this->saringTahun))
      ->when($this->saringJenis !== '', fn ($q) => $q->where('jenis', $this->saringJenis))
      ->when($this->saringSumber === 'ipkd', fn ($q) => $q->whereNotNull('dokumen_ipkd_id'))
      ->when($this->saringSumber === 'unggah', fn ($q) => $q->whereNull('dokumen_ipkd_id'));
  }

  protected function kolomCari(): array
  {
    return ['judul', 'tahun_anggaran', 'keterangan'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'tahun' => 'tahun_anggaran', 'disahkan' => 'tgl_disahkan', 'diunduh' => 'total_unduh'];
  }

  /** Terbaru dulu menurut tanggal disahkan (yang belum bertanggal di akhir), lalu tahun anggaran dan urutan jenis. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tgl_disahkan')->orderByDesc('tahun_anggaran')->urutJenis()->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ipkd.laporan-keuangan';
  }

  protected function judul(): string
  {
    return 'Laporan Keuangan';
  }

  public function updatedSaringTahun(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  public function updatedSaringJenis(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  public function updatedSaringSumber(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  /** Laporan lain (selain yang sedang diubah) yang sudah menautkan dokumen IPKD ini, atau null. */
  private function laporanLainDenganIpkd(int $ipkdId): ?Laporan
  {
    return Laporan::where('dokumen_ipkd_id', $ipkdId)
      ->when($this->ubahId, fn ($q) => $q->whereKeyNot($this->ubahId))
      ->first(['id', 'judul', 'tahun_anggaran']);
  }

  private function pesanIpkdDipakai(Laporan $lain): string
  {
    return "Dokumen IPKD ini sudah dipakai laporan “{$lain->judul}” (TA {$lain->tahun_anggaran}). Pilih dokumen lain, atau ubah laporan itu.";
  }

  /**
   * Dokumen IPKD dipilih: judul, tahun, dan tanggal diisi dari dokumen itu (masih bisa diubah). Dokumen yang sudah
   * dipakai laporan lain (mis. baru saja dipakai admin lain) langsung ditolak tanpa mengisi apa pun.
   */
  public function updatedDokumenIpkdId(): void
  {
    $d = ctype_digit($this->dokumenIpkdId) ? DokumenIPKD::find((int) $this->dokumenIpkdId) : null;
    if (! $d) {
      return;
    }

    if ($lain = $this->laporanLainDenganIpkd($d->id)) {
      $this->addError('dokumenIpkdId', $this->pesanIpkdDipakai($lain));

      return;
    }

    $this->judulLaporan = (string) $d->judul;
    $this->tahun_anggaran = (string) $d->tahun_pelaporan;
    $this->tgl_disahkan = $d->tgl_disahkan ? substr((string) $d->tgl_disahkan, 0, 10) : '';
    $this->tgl_publish = $d->tgl_publish ? substr((string) $d->tgl_publish, 0, 10) : '';
    $this->resetValidation(['dokumenIpkdId', 'judulLaporan', 'tahun_anggaran']);
  }

  public function tambah(): void
  {
    $this->reset('dokumenIpkdId', 'judulLaporan', 'tgl_disahkan', 'keterangan', 'lampiran', 'berkasBaru');
    $this->sumber = isset(self::SUMBER[$this->saringSumber]) ? $this->saringSumber : 'ipkd';
    $this->jenis = $this->saringJenis;
    $this->tahun_anggaran = $this->saringTahun ?: (string) now()->year;
    $this->tgl_publish = now()->toDateString();
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('berkasBaru');
    $this->sumber = $data->dokumen_ipkd_id ? 'ipkd' : 'unggah';
    $this->dokumenIpkdId = $data->dokumen_ipkd_id ? (string) $data->dokumen_ipkd_id : '';
    $this->jenis = (string) $data->jenis;
    $this->judulLaporan = (string) $data->judul;
    $this->tahun_anggaran = (string) $data->tahun_anggaran;
    $this->tgl_disahkan = $data->tgl_disahkan?->toDateString() ?? '';
    $this->tgl_publish = $data->tgl_publish?->toDateString() ?? '';
    $this->keterangan = (string) $data->keterangan;
    $this->lampiran = $data->lampiran;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $dariIpkd = $this->sumber === 'ipkd';

    $this->validate([
      'sumber' => ['required', Rule::in(['ipkd', 'unggah'])],
      'dokumenIpkdId' => $dariIpkd ? ['required', 'integer', Rule::exists('dokumen_ipkd', 'id'), function (string $atribut, mixed $nilai, \Closure $gagal) {
        if (ctype_digit((string) $nilai) && ($lain = $this->laporanLainDenganIpkd((int) $nilai))) {
          $gagal($this->pesanIpkdDipakai($lain));
        }
      }] : ['nullable'],
      'berkasBaru' => $dariIpkd ? ['nullable'] : [$this->lampiran ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,zip,rar', 'max:' . BatasUnggah::berkasKb()],
      'jenis' => ['required', Rule::in(array_keys(Laporan::JENIS))],
      'judulLaporan' => ['required', 'string', 'max:255'],
      'tahun_anggaran' => ['required', 'digits:4'],
      'tgl_disahkan' => ['nullable', 'date'],
      'tgl_publish' => ['nullable', 'date'],
      'keterangan' => ['nullable', 'string', 'max:255'],
    ], [
      'berkasBaru.mimes' => 'Format berkas: PDF, gambar, ZIP, atau RAR.',
      'berkasBaru.required' => 'Unggah berkas laporan, atau pilih sumber "Ambil dari dokumen IPKD".',
      'dokumenIpkdId.required' => 'Pilih dokumen IPKD yang menjadi sumber berkas.',
    ], [
      'dokumenIpkdId' => 'dokumen IPKD',
      'berkasBaru' => 'berkas laporan',
      'jenis' => 'jenis laporan',
      'judulLaporan' => 'judul',
      'tahun_anggaran' => 'tahun anggaran',
      'tgl_disahkan' => 'tanggal disahkan',
      'tgl_publish' => 'tanggal publikasi',
    ]);

    $data = $this->ubahId ? Laporan::findOrFail($this->ubahId) : new Laporan;
    // Sumber dokumen IPKD: berkas unggahan lama (bila ada) dikosongkan, sehingga dihapus oleh model (LaporanKeuangan::booted).
    $data->fill([
      'jenis' => $this->jenis,
      'judul' => trim($this->judulLaporan),
      'tahun_anggaran' => $this->tahun_anggaran,
      'tgl_disahkan' => $this->tgl_disahkan ?: null,
      'tgl_publish' => $this->tgl_publish ?: null,
      'keterangan' => trim($this->keterangan) ?: null,
      'dokumen_ipkd_id' => $dariIpkd ? (int) $this->dokumenIpkdId : null,
      'lampiran' => $dariIpkd ? null : ($this->berkasBaru ? $this->simpanDokumen($this->berkasBaru, 'laporan-keuangan') : $data->lampiran),
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Laporan keuangan diperbarui.' : 'Laporan keuangan ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    // Pilihan sumber: dokumen IPKD berlampiran yang belum dipakai laporan lain, per tahun pelaporan; dokumen yang sedang
    // dipilih tetap ikut (walau lampirannya sudah kosong atau sudah dipakai, supaya pesan galatnya jelas).
    $dipakaiLain = Laporan::query()->select('dokumen_ipkd_id')->whereNotNull('dokumen_ipkd_id')
      ->when($this->ubahId, fn ($q) => $q->whereKeyNot($this->ubahId));
    $pilihanIpkd = DokumenIPKD::query()
      ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('lampiran')->where('lampiran', '!=', '')->whereNotIn('id', $dipakaiLain))
        ->when(ctype_digit($this->dokumenIpkdId), fn ($w) => $w->orWhere('id', (int) $this->dokumenIpkdId)))
      ->orderByDesc('tahun_pelaporan')->orderBy('judul')
      ->get(['id', 'judul', 'tahun_pelaporan', 'lampiran'])
      ->groupBy('tahun_pelaporan');

    $terpilih = ctype_digit($this->dokumenIpkdId) ? $pilihanIpkd->flatten()->firstWhere('id', (int) $this->dokumenIpkdId) : null;

    return [
      'daftarTahun' => Laporan::distinct()->orderByDesc('tahun_anggaran')->pluck('tahun_anggaran'),
      'pilihanIpkd' => $pilihanIpkd,
      'ipkdTerpilih' => $terpilih,
      'tahunBawaan' => Laporan::tahunBawaan(),
    ];
  }
}
