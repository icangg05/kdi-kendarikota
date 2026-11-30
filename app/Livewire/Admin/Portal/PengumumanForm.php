<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\Pengumuman;
use App\Support\BatasUnggah;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;

/**
 * Buat/ubah pengumuman (/admin/pengumuman/create, /admin/pengumuman/{id}/edit). Deskripsi opsional memakai editor teks
 * (HTML) dan tampil lengkap di modal "Detail pengumuman" di portal.
 */
class PengumumanForm extends Komponen
{
  use SimpanBerkas;

  #[Locked]
  public ?int $dataId = null;

  public string $judul = '';

  public string $deskripsi = '';

  public string $link = '';

  public string $sumber = '';

  public string $tanggal = '';

  public ?string $gambar = null;

  public $gambarBaru = null;

  public bool $kosongkanGambar = false;

  public function mount(?int $id = null): void
  {
    if ($id === null) {
      $this->tanggal = now()->format('Y-m-d\TH:i');

      return;
    }

    $data = Pengumuman::findOrFail($id);
    $this->dataId = $data->id;
    $this->judul = (string) $data->judul;
    $this->deskripsi = $data->deskripsiHtml();
    $this->link = (string) $data->link;
    $this->sumber = (string) $data->sumber;
    $this->tanggal = $data->tanggal?->format('Y-m-d\TH:i') ?? '';
    $this->gambar = $data->gambar;
  }

  public function simpan(): void
  {
    $maks = Pengumuman::MAKS_JUDUL;
    $this->validate([
      'judul' => ['required', 'string', "max:{$maks}"],
      'deskripsi' => ['nullable', 'string'],
      'link' => ['required', 'string', 'max:255'],
      'sumber' => ['required', 'string', "max:{$maks}"],
      'tanggal' => ['required', 'date'],
      'gambarBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['link' => 'link file', 'gambarBaru' => 'gambar']);

    $data = $this->dataId ? Pengumuman::findOrFail($this->dataId) : new Pengumuman;
    $data->fill([
      'judul' => $this->judul,
      // Editor kosong mengirim '': disimpan null agar portal tahu pengumuman ini tanpa deskripsi.
      'deskripsi' => trim($this->deskripsi) === '' ? null : $this->deskripsi,
      'link' => $this->link,
      'sumber' => $this->sumber,
      'tanggal' => Carbon::parse($this->tanggal),
      'gambar' => $this->gambarAkhir($data->gambar, $this->gambarBaru, $this->kosongkanGambar, 'pengumuman'),
    ])->save();

    $this->toastNanti($this->dataId ? 'Pengumuman diperbarui.' : 'Pengumuman ditambahkan.');
    $this->redirectRoute('admin.pengumuman', navigate: true);
  }

  public function render()
  {
    return view('livewire.admin.portal.pengumuman-form', ['maks' => Pengumuman::MAKS_JUDUL])
      ->title($this->dataId ? 'Ubah pengumuman' : 'Buat pengumuman');
  }
}
