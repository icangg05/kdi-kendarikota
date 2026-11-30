<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Komponen;
use App\Models\Halaman;
use Livewire\Attributes\Locked;

/** Ubah isi halaman profil (Sejarah / Visi Misi). Judul dan alamatnya (slug) tetap. */
class HalamanUbah extends Komponen
{
  #[Locked]
  public int $dataId;

  public string $judul = '';

  public string $isi = '';

  public function mount(int $id): void
  {
    $halaman = Halaman::findOrFail($id);
    $this->dataId = $halaman->id;
    $this->judul = (string) $halaman->judul;
    $this->isi = (string) $halaman->isi;
  }

  public function simpan(): void
  {
    $this->validate(['isi' => ['nullable', 'string']], [], ['isi' => 'isi konten']);

    Halaman::findOrFail($this->dataId)->update(['isi' => $this->isi]);
    $this->toastNanti("Isi “{$this->judul}” disimpan.");
    $this->redirectRoute('admin.halaman', navigate: true);
  }

  public function render()
  {
    return view('livewire.admin.portal.halaman-ubah')->title("Ubah {$this->judul}");
  }
}
