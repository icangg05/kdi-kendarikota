<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\Agenda;
use App\Support\BatasUnggah;
use Livewire\Attributes\Locked;

/**
 * Tambah/ubah agenda (/admin/agenda/create, /admin/agenda/{id}/edit). Deskripsi memakai editor teks (HTML) dan tampil
 * lengkap di modal "Detail agenda" di portal.
 */
class AgendaForm extends Komponen
{
  use SimpanBerkas;

  #[Locked]
  public ?int $dataId = null;

  public string $nama = '';

  public string $tanggal = '';

  public string $lokasi = '';

  public string $deskripsi = '';

  public ?string $gambar = null;

  public $gambarBaru = null;

  public bool $kosongkanGambar = false;

  public function mount(?int $id = null): void
  {
    if ($id === null) {
      $this->tanggal = now()->toDateString();

      return;
    }

    $data = Agenda::findOrFail($id);
    $this->dataId = $data->id;
    $this->nama = (string) $data->nama;
    $this->tanggal = $data->tanggal?->toDateString() ?? '';
    $this->lokasi = (string) $data->lokasi;
    // Deskripsi lama berupa teks biasa: dibuka di editor sebagai paragraf.
    $this->deskripsi = $data->deskripsiHtml();
    $this->gambar = $data->gambar;
  }

  public function simpan(): void
  {
    $this->validate([
      'nama' => ['required', 'string', 'max:255'],
      'tanggal' => ['required', 'date'],
      'lokasi' => ['required', 'string', 'max:' . Agenda::MAKS_LOKASI],
      'deskripsi' => ['required', 'string'],
      'gambarBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['nama' => 'nama kegiatan', 'gambarBaru' => 'foto kegiatan']);

    $data = $this->dataId ? Agenda::findOrFail($this->dataId) : new Agenda;
    $data->fill([
      'nama' => $this->nama,
      'tanggal' => $this->tanggal,
      'lokasi' => $this->lokasi,
      'deskripsi' => $this->deskripsi,
      'gambar' => $this->gambarAkhir($data->gambar, $this->gambarBaru, $this->kosongkanGambar, 'agenda'),
    ])->save();

    $this->toastNanti($this->dataId ? 'Agenda diperbarui.' : 'Agenda ditambahkan.');
    $this->redirectRoute('admin.agenda', navigate: true);
  }

  public function render()
  {
    return view('livewire.admin.portal.agenda-form', ['maksLokasi' => Agenda::MAKS_LOKASI])->title($this->dataId ? 'Ubah agenda' : 'Tambah agenda');
  }
}
