<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Komponen;
use App\Models\PengajuanKeberatan;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class KeberatanUbah extends Komponen
{
  private const KOLOM = [
    'nomor_registrasi', 'nomor_ktp', 'status', 'catatan', 'tujuan_penggunaan', 'kasus_posisi', 'alasan', 'tanggal_diajukan',
    'nama_pemohon', 'alamat_pemohon', 'pekerjaan', 'no_hp_pemohon', 'nama_kuasa_pemohon', 'alamat_kuasa_pemohon', 'no_hp_kuasa_pemohon',
  ];

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  #[Locked]
  public int $dataId;

  public array $isian = [];

  public bool $tanyaHapus = false;

  public function mount(int $id): void
  {
    $data = PengajuanKeberatan::findOrFail($id);
    $this->dataId = $data->id;
    $this->isian = collect(self::KOLOM)->mapWithKeys(fn ($k) => [$k => (string) $data->{$k}])->all();
    $this->isian['tanggal_diajukan'] = $data->tanggal_diajukan ? substr((string) $data->tanggal_diajukan, 0, 10) : '';
  }

  public function simpan(): void
  {
    $this->validate([
      'isian.nomor_ktp' => ['required', 'string', 'max:50'],
      'isian.status' => ['required', Rule::in(array_keys(Keberatan::STATUS))],
      'isian.catatan' => ['nullable', 'string'],
      'isian.tujuan_penggunaan' => ['nullable', 'string'],
      'isian.kasus_posisi' => ['required', 'string'],
      'isian.alasan' => ['required', Rule::in(Keberatan::ALASAN)],
      'isian.tanggal_diajukan' => ['required', 'date'],
      'isian.nama_pemohon' => ['required', 'string', 'max:255'],
      'isian.alamat_pemohon' => ['required', 'string'],
      'isian.pekerjaan' => ['required', 'string', 'max:255'],
      'isian.no_hp_pemohon' => ['required', 'string', 'max:30'],
      'isian.nama_kuasa_pemohon' => ['nullable', 'string', 'max:255'],
      'isian.alamat_kuasa_pemohon' => ['nullable', 'string'],
      'isian.no_hp_kuasa_pemohon' => ['nullable', 'string', 'max:30'],
    ], [], [
      'isian.nomor_ktp' => 'nomor KTP',
      'isian.kasus_posisi' => 'kasus posisi',
      'isian.tanggal_diajukan' => 'tanggal diajukan',
      'isian.nama_pemohon' => 'nama pemohon',
      'isian.alamat_pemohon' => 'alamat pemohon',
      'isian.no_hp_pemohon' => 'nomor HP pemohon',
    ]);

    $data = PengajuanKeberatan::findOrFail($this->dataId);
    $data->fill(collect($this->isian)->except('nomor_registrasi')->map(fn ($v) => filled($v) ? $v : null)->all())->save();

    $this->toastNanti("Keberatan {$data->nomor_registrasi} diperbarui.");
    $this->redirectRoute('ppid.keberatan', navigate: true);
  }

  public function hapus(): void
  {
    $data = PengajuanKeberatan::findOrFail($this->dataId);
    $data->delete();
    $this->toastNanti("Keberatan {$data->nomor_registrasi} dihapus.");
    $this->redirectRoute('ppid.keberatan', navigate: true);
  }

  public function batalHapus(): void
  {
    $this->tanyaHapus = false;
  }

  public function render()
  {
    return view('livewire.admin.ppid.keberatan-ubah', ['status' => Keberatan::STATUS, 'alasan' => Keberatan::ALASAN])
      ->title('Keberatan ' . $this->isian['nomor_registrasi']);
  }
}
