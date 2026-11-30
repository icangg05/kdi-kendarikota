<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\PermohonanInformasi;
use App\Support\BatasUnggah;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/** Rincian dan perbaikan data satu permohonan informasi (/admin-ppid/permohonan-informasi/{id}/edit). */
class PermohonanUbah extends Komponen
{
  use SimpanBerkas;

  public const CARA_MEMPEROLEH = ['Melihat', 'Membaca', 'Mendengarkan', 'Mencatat'];

  public const SALINAN = ['Hardcopy', 'Softcopy'];

  public const CARA_SALINAN = ['Mengambil Langsung', 'Kurir', 'POS', 'Fax', 'Email', 'WhatsApp'];

  private const KOLOM = [
    'nomor_registrasi', 'nama_pemohon', 'nomor_ktp', 'nomor_pengesahan', 'alamat', 'pekerjaan', 'no_hp', 'email',
    'rincian_informasi', 'tujuan_permohonan', 'cara_memperoleh_informasi', 'mendapatkan_salinan', 'cara_mendapatkan_salinan',
    'tanggal_diajukan', 'status', 'catatan',
  ];

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  #[Locked]
  public int $dataId;

  public array $isian = [];

  public ?string $foto_ktp = null;

  public $fotoBaru = null;

  public ?string $lampiran = null;

  public bool $tanyaHapus = false;

  public function mount(int $id): void
  {
    $data = PermohonanInformasi::findOrFail($id);
    $this->dataId = $data->id;
    $this->isian = collect(self::KOLOM)->mapWithKeys(fn ($k) => [$k => (string) $data->{$k}])->all();
    $this->isian['tanggal_diajukan'] = $data->tanggal_diajukan ? substr((string) $data->tanggal_diajukan, 0, 10) : '';
    $this->foto_ktp = $data->foto_ktp;
    $this->lampiran = $data->lampiran;
  }

  public function simpan(): void
  {
    $this->validate([
      'isian.nama_pemohon' => ['required', 'string', 'max:255'],
      'isian.nomor_ktp' => ['required', 'string', 'max:50'],
      'isian.nomor_pengesahan' => ['nullable', 'string', 'max:255'],
      'isian.alamat' => ['required', 'string'],
      'isian.pekerjaan' => ['required', 'string', 'max:255'],
      'isian.no_hp' => ['required', 'string', 'max:30'],
      'isian.email' => ['required', 'email', 'max:255'],
      'isian.rincian_informasi' => ['required', 'string'],
      'isian.tujuan_permohonan' => ['required', 'string'],
      'isian.cara_memperoleh_informasi' => ['required', Rule::in(self::CARA_MEMPEROLEH)],
      'isian.mendapatkan_salinan' => ['required', Rule::in(self::SALINAN)],
      'isian.cara_mendapatkan_salinan' => ['required', Rule::in(self::CARA_SALINAN)],
      'isian.tanggal_diajukan' => ['required', 'date'],
      'fotoBaru' => [filled($this->foto_ktp) ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], [
      'isian.nama_pemohon' => 'nama pemohon',
      'isian.nomor_ktp' => 'nomor KTP',
      'isian.nomor_pengesahan' => 'nomor pengesahan',
      'isian.alamat' => 'alamat',
      'isian.pekerjaan' => 'pekerjaan',
      'isian.no_hp' => 'nomor HP',
      'isian.email' => 'email',
      'isian.rincian_informasi' => 'rincian informasi',
      'isian.tujuan_permohonan' => 'tujuan permohonan',
      'isian.cara_memperoleh_informasi' => 'cara memperoleh informasi',
      'isian.mendapatkan_salinan' => 'bentuk salinan',
      'isian.cara_mendapatkan_salinan' => 'cara mendapatkan salinan',
      'isian.tanggal_diajukan' => 'tanggal diajukan',
      'fotoBaru' => 'foto KTP',
    ]);

    $data = PermohonanInformasi::findOrFail($this->dataId);
    $ubah = collect($this->isian)->except(['nomor_registrasi', 'status', 'catatan'])->map(fn ($v) => filled($v) ? $v : null)->all();
    $data->fill($ubah);

    if ($this->fotoBaru) {
      // Nama acak penuh: folder foto-ktp ada di disk publik, nama asli + 4 karakter terlalu mudah ditebak.
      $data->foto_ktp = $this->simpanGambar($this->fotoBaru, 'foto-ktp', acak: true);
    }

    $data->save();
    $this->toastNanti("Permohonan {$data->nomor_registrasi} diperbarui.");
    $this->redirectRoute('ppid.permohonan', navigate: true);
  }

  public function hapus(): void
  {
    $data = PermohonanInformasi::findOrFail($this->dataId);
    $data->delete();
    $this->toastNanti("Permohonan {$data->nomor_registrasi} dihapus.");
    $this->redirectRoute('ppid.permohonan', navigate: true);
  }

  public function batalHapus(): void
  {
    $this->tanyaHapus = false;
  }

  public function render()
  {
    return view('livewire.admin.ppid.permohonan-ubah', ['statusInfo' => Permohonan::STATUS[$this->isian['status']] ?? null])
      ->title('Permohonan ' . $this->isian['nomor_registrasi']);
  }
}
