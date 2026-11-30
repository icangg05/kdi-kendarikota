<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\Jabatan;
use App\Models\OPD;
use App\Models\Pejabat;
use App\Support\BatasUnggah;
use Livewire\Attributes\Locked;

/**
 * Tambah/ubah pejabat (/admin/pejabat/create, /admin/pejabat/{id}/edit). Dibuka dari modal Daftar jabatan
 * (?dari=jabatan): tombol kembali, Batal, dan Simpan menuju Daftar jabatan, dan menu itu yang aktif di sidebar.
 */
class PejabatForm extends Komponen
{
  use SimpanBerkas;

  #[Locked]
  public ?int $dataId = null;

  public string $nama = '';

  public string|int $jabatan_id = '';

  public string|int|null $opd_id = '';

  public string $tahun_periode = '';

  public string $keterangan = '';

  public string $facebook = '';

  public string $twitter = '';

  public string $instagram = '';

  public ?string $foto = null;

  public $fotoBaru = null;

  public bool $kosongkanFoto = false;

  #[Locked]
  public bool $dariJabatan = false;

  public function mount(?int $id = null): void
  {
    $this->dariJabatan = request()->query('dari') === 'jabatan';

    if ($id === null) {
      return;
    }

    $data = Pejabat::findOrFail($id);
    $this->dataId = $data->id;

    foreach (['nama', 'tahun_periode', 'keterangan', 'facebook', 'twitter', 'instagram'] as $kolom) {
      $this->{$kolom} = (string) $data->{$kolom};
    }

    $this->jabatan_id = (string) $data->jabatan_id;
    $this->opd_id = (string) $data->opd_id;
    $this->foto = $data->foto;
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255'],
      'jabatan_id' => ['required', 'exists:jabatan,id'],
      'opd_id' => ['nullable', 'exists:opd,id'],
      'tahun_periode' => ['nullable', 'string', 'max:20'],
      'keterangan' => ['nullable', 'string'],
      'facebook' => ['nullable', 'string', 'max:255'],
      'twitter' => ['nullable', 'string', 'max:255'],
      'instagram' => ['nullable', 'string', 'max:255'],
      'fotoBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['jabatan_id' => 'jabatan', 'opd_id' => 'OPD', 'fotoBaru' => 'foto']);

    $data = $this->dataId ? Pejabat::findOrFail($this->dataId) : new Pejabat;
    $data->fill([
      'nama' => $this->nama,
      'jabatan_id' => (int) $this->jabatan_id,
      'opd_id' => filled($this->opd_id) ? (int) $this->opd_id : null,
      'tahun_periode' => $this->tahun_periode ?: null,
      'keterangan' => $this->keterangan ?: null,
      'facebook' => $this->facebook ?: null,
      'twitter' => $this->twitter ?: null,
      'instagram' => $this->instagram ?: null,
      'foto' => $this->gambarAkhir($data->foto, $this->fotoBaru, $this->kosongkanFoto, 'foto-pejabat'),
    ])->save();

    $this->toastNanti($this->dataId ? "Data {$data->nama} diperbarui." : "{$data->nama} ditambahkan.");
    $this->redirectRoute($this->ruteKembali(), navigate: true);
  }

  private function ruteKembali(): string
  {
    return $this->dariJabatan ? 'admin.jabatan' : 'admin.pejabat';
  }

  public function render()
  {
    return view('livewire.admin.portal.pejabat-form', [
      'daftarJabatan' => Jabatan::orderBy('sort')->pluck('nama', 'id'),
      'daftarOpd' => OPD::orderBy('nama')->pluck('nama', 'id'),
      'kembali' => route($this->ruteKembali()),
      'labelKembali' => $this->dariJabatan ? 'Daftar jabatan' : 'Wali kota & pejabat',
    ])->title($this->dataId ? 'Ubah pejabat' : 'Tambah pejabat')
      ->layoutData($this->dariJabatan ? ['menuAktif' => 'admin.jabatan'] : []);
  }
}
