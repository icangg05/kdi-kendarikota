<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Concerns\GambarEditor;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\PPID;
use App\Support\BatasUnggah;
use Livewire\Attributes\Locked;

class TentangUbah extends Komponen
{
  use GambarEditor;
  use SimpanBerkas;

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  #[Locked]
  public int $dataId;

  public string $label = '';

  public string $konten = '';

  public ?string $lampiran = null;

  public $berkasBaru = null;

  public bool $kosongkanBerkas = false;

  public function mount(int $id): void
  {
    $data = PPID::findOrFail($id);
    $this->dataId = $data->id;
    $this->label = (string) $data->label;
    $this->konten = (string) $data->konten;
    $this->lampiran = $data->lampiran;
  }

  public function simpan(): void
  {
    $this->validate([
      'label' => ['required', 'string', 'max:255'],
      'konten' => ['required', 'string'],
      'berkasBaru' => ['nullable', 'file', 'mimes:pdf', 'max:' . BatasUnggah::berkasKb()],
    ], ['berkasBaru.mimes' => 'Hanya berkas PDF yang diperbolehkan.'], ['label' => 'nama menu', 'konten' => 'isi konten', 'berkasBaru' => 'dokumen']);

    $data = PPID::findOrFail($this->dataId);
    $data->fill([
      'label' => $this->label,
      'konten' => $this->konten,
      'lampiran' => match (true) {
        $this->berkasBaru !== null => $this->simpanDokumen($this->berkasBaru, 'dokumen-ppid'),
        $this->kosongkanBerkas => null,
        default => $data->lampiran,
      },
    ])->save();

    $this->toastNanti("“{$data->label}” disimpan.");
    $this->redirectRoute('ppid.tentang', navigate: true);
  }

  public function render()
  {
    return view('livewire.admin.ppid.tentang-ubah')->title("Ubah {$this->label}");
  }
}
