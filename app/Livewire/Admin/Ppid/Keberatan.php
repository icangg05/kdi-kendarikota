<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\HalamanDaftar;
use App\Models\PengajuanKeberatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/** Pengajuan keberatan dari form publik /ppid/form-pengajuan: konfirmasi, rincian, ubah, hapus. Khusus admin PPID. */
class Keberatan extends HalamanDaftar
{
  public const STATUS = [
    'Pending' => ['label' => 'Menunggu', 'lencana' => 'peringatan'],
    'Selesai' => ['label' => 'Selesai', 'lencana' => 'sukses'],
  ];

  public const ALASAN = [
    'Permohonan informasi ditolak',
    'Informasi berkala tidak disediakan',
    'Permintaan informasi tidak ditanggapi',
    'Permintaan informasi ditanggapi tidak sebagaimana yang diminta',
    'Permintaan informasi tidak terpenuhi',
    'Biaya yang dikenakan tidak wajar',
    'Informasi disampaikan melebihi jangka waktu yang ditentukan',
  ];

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  protected string $labelData = 'pengajuan keberatan';

  #[Url(as: 'status', except: '')]
  public string $saringStatus = '';

  public bool $konfirmasiTerbuka = false;

  #[Locked]
  public ?int $konfirmasiId = null;

  #[Locked]
  public ?int $rincianId = null;

  public string $status = 'Pending';

  public string $catatan = '';

  protected function query(): Builder
  {
    return PengajuanKeberatan::query()->when(isset(self::STATUS[$this->saringStatus]), fn ($q) => $q->where('status', $this->saringStatus));
  }

  protected function kolomCari(): array
  {
    return ['nomor_registrasi', 'nama_pemohon', 'alasan'];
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
    return 'livewire.admin.ppid.keberatan';
  }

  protected function judul(): string
  {
    return 'Pengajuan keberatan';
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

  public function rincian(int $id): void
  {
    $this->rincianId = $this->query()->findOrFail($id)->id;
  }

  public function tutupRincian(): void
  {
    $this->rincianId = null;
  }

  public function konfirmasi(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->resetValidation();
    $this->rincianId = null;
    $this->konfirmasiId = $data->id;
    $this->status = isset(self::STATUS[$data->status]) ? $data->status : 'Pending';
    $this->catatan = (string) $data->catatan;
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
    ]);

    $data = PengajuanKeberatan::findOrFail($this->konfirmasiId);
    $data->update(['status' => $this->status, 'catatan' => filled($this->catatan) ? $this->catatan : null]);

    $this->konfirmasiTerbuka = false;
    $this->toast("Keberatan {$data->nomor_registrasi}: " . mb_strtolower(self::STATUS[$this->status]['label']) . '.');
  }

  protected function dataTampilan(): array
  {
    return [
      'jumlahStatus' => PengajuanKeberatan::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
      'dataRincian' => $this->rincianId ? PengajuanKeberatan::find($this->rincianId) : null,
    ];
  }
}
