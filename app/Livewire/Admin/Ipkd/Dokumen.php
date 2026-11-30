<?php

namespace App\Livewire\Admin\Ipkd;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\DokumenIPKD;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/** Dokumen pelaporan IPKD per tahun (/admin-ipkd/dokumen-ipkd); tampil di /ppid/ipkd. */
class Dokumen extends HalamanDaftar
{
  use SimpanBerkas;

  protected string $kunciPanel = 'ipkd';

  protected string $labelData = 'dokumen IPKD';

  #[Url(as: 'tahun', except: '')]
  public string $saringTahun = '';

  public string $judulDokumen = '';

  public string $tahun_pelaporan = '';

  public string $tgl_publish = '';

  public string $tgl_disahkan = '';

  public ?string $lampiran = null;

  public $berkasBaru = null;

  protected function query(): Builder
  {
    return DokumenIPKD::query()->when($this->saringTahun !== '', fn ($q) => $q->where('tahun_pelaporan', $this->saringTahun));
  }

  protected function kolomCari(): array
  {
    return ['judul', 'tahun_pelaporan'];
  }

  protected function kolomUrut(): array
  {
    return ['judul' => 'judul', 'tahun' => 'tahun_pelaporan', 'publish' => 'tgl_publish', 'disahkan' => 'tgl_disahkan'];
  }

  /** Terbaru dulu menurut tanggal disahkan (yang belum bertanggal di akhir), lalu tahun pelaporan. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tgl_disahkan')->orderByDesc('tahun_pelaporan')->orderByDesc('id');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ipkd.dokumen';
  }

  protected function judul(): string
  {
    return 'Dokumen IPKD';
  }

  public function updatedSaringTahun(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  public function tambah(): void
  {
    $this->reset('judulDokumen', 'tgl_disahkan', 'lampiran', 'berkasBaru');
    $this->tahun_pelaporan = $this->saringTahun ?: (string) now()->year;
    $this->tgl_publish = now()->toDateString();
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->reset('berkasBaru');
    $this->judulDokumen = (string) $data->judul;
    $this->tahun_pelaporan = (string) $data->tahun_pelaporan;
    $this->tgl_publish = $data->tgl_publish ? substr((string) $data->tgl_publish, 0, 10) : '';
    $this->tgl_disahkan = $data->tgl_disahkan ? substr((string) $data->tgl_disahkan, 0, 10) : '';
    $this->lampiran = $data->lampiran;
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'judulDokumen' => ['required', 'string', 'max:255'],
      'tahun_pelaporan' => ['required', 'digits:4'],
      'tgl_publish' => ['nullable', 'date'],
      'tgl_disahkan' => ['nullable', 'date'],
      'berkasBaru' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,zip,rar', 'max:' . BatasUnggah::berkasKb()],
    ], ['berkasBaru.mimes' => 'Format berkas: PDF, gambar, ZIP, atau RAR.'], [
      'judulDokumen' => 'judul dokumen',
      'tahun_pelaporan' => 'tahun pelaporan',
      'tgl_publish' => 'tanggal publikasi',
      'tgl_disahkan' => 'tanggal disahkan',
      'berkasBaru' => 'lampiran',
    ]);

    $data = $this->ubahId ? DokumenIPKD::findOrFail($this->ubahId) : new DokumenIPKD;
    $data->fill([
      'judul' => $this->judulDokumen,
      'tahun_pelaporan' => $this->tahun_pelaporan,
      'tgl_publish' => $this->tgl_publish ?: null,
      'tgl_disahkan' => $this->tgl_disahkan ?: null,
      'lampiran' => $this->berkasBaru ? $this->simpanDokumen($this->berkasBaru, 'dokumen-ipkd') : $data->lampiran,
    ])->save();

    $this->tutup();
    $this->toast($this->ubahId ? 'Dokumen IPKD diperbarui.' : 'Dokumen IPKD ditambahkan.');
  }

  protected function dataTampilan(): array
  {
    return ['daftarTahun' => DokumenIPKD::whereNotNull('tahun_pelaporan')->distinct()->orderByDesc('tahun_pelaporan')->pluck('tahun_pelaporan')];
  }
}
