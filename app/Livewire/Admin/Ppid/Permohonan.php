<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\PermohonanInformasi;
use App\Support\BatasUnggah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Permohonan informasi dari warga (form publik /ppid/form-permohonan). Tidak dibuat dari admin; admin PPID
 * mengonfirmasi (status, catatan, dokumen balasan), mengubah, atau menghapusnya.
 */
class Permohonan extends HalamanDaftar
{
  use SimpanBerkas;

  public const STATUS = [
    'Pending' => ['label' => 'Menunggu', 'lencana' => 'peringatan'],
    'Disetujui' => ['label' => 'Disetujui', 'lencana' => 'sukses'],
    'Ditolak' => ['label' => 'Ditolak', 'lencana' => 'bahaya'],
  ];

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  protected string $labelData = 'permohonan';

  #[Url(as: 'status', except: '')]
  public string $saringStatus = '';

  public bool $konfirmasiTerbuka = false;

  #[Locked]
  public ?int $konfirmasiId = null;

  public string $status = 'Pending';

  public string $catatan = '';

  public ?string $lampiran = null;

  public $berkasBaru = null;

  public bool $kosongkanBerkas = false;

  protected function query(): Builder
  {
    return PermohonanInformasi::query()->when(isset(self::STATUS[$this->saringStatus]), fn ($q) => $q->where('status', $this->saringStatus));
  }

  protected function kolomCari(): array
  {
    return ['nomor_registrasi', 'nama_pemohon', 'rincian_informasi'];
  }

  /** Terbaru dulu menurut tanggal; data bertanggal sama yang terakhir masuk di atas. */
  protected function urutanBawaan(Builder $query): void
  {
    $query->orderByDesc('tanggal_diajukan')->orderByDesc('id');
  }

  protected function kolomUrut(): array
  {
    return ['nomor' => 'nomor_registrasi', 'nama' => 'nama_pemohon', 'tanggal' => 'tanggal_diajukan'];
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ppid.permohonan';
  }

  protected function judul(): string
  {
    return 'Permohonan informasi';
  }

  protected function namaData(Model $data): string
  {
    return "{$data->nomor_registrasi} ({$data->nama_pemohon})";
  }

  public function updatedSaringStatus(): void
  {
    $this->resetPage();
    $this->terpilih = [];
  }

  public function konfirmasi(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->resetValidation();
    $this->reset('berkasBaru', 'kosongkanBerkas');
    $this->konfirmasiId = $data->id;
    $this->status = isset(self::STATUS[$data->status]) ? $data->status : 'Pending';
    $this->catatan = (string) $data->catatan;
    $this->lampiran = $data->lampiran;
    $this->konfirmasiTerbuka = true;
  }

  public function tutupKonfirmasi(): void
  {
    $this->konfirmasiTerbuka = false;
    $this->resetValidation();
  }

  public function simpanKonfirmasi(): void
  {
    $this->validate([
      'status' => ['required', Rule::in(array_keys(self::STATUS))],
      'catatan' => ['nullable', 'string'],
      'berkasBaru' => ['nullable', 'file', 'mimes:pdf', 'max:' . BatasUnggah::berkasKb()],
    ], ['berkasBaru.mimes' => 'Hanya berkas PDF yang diperbolehkan.'], ['berkasBaru' => 'dokumen']);

    $data = PermohonanInformasi::findOrFail($this->konfirmasiId);
    $data->update([
      'status' => $this->status,
      'catatan' => filled($this->catatan) ? $this->catatan : null,
      'lampiran' => match (true) {
        $this->berkasBaru !== null => $this->simpanDokumen($this->berkasBaru, 'dokumen-ppid'),
        $this->kosongkanBerkas => null,
        default => $data->lampiran,
      },
    ]);

    $this->konfirmasiTerbuka = false;
    $this->toast("Permohonan {$data->nomor_registrasi}: " . mb_strtolower(self::STATUS[$this->status]['label']) . '.');
  }

  protected function dataTampilan(): array
  {
    return ['jumlahStatus' => PermohonanInformasi::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')];
  }
}
