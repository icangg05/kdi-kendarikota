<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Concerns\GambarEditor;
use App\Livewire\Admin\Concerns\SimpanBerkas;
use App\Livewire\Admin\Komponen;
use App\Models\RuangLingkup as Model;
use App\Support\BatasUnggah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Halaman Ruang Lingkup (satu data): judul, tanggal, isi dengan gambar, dan sampul. */
class RuangLingkup extends Komponen
{
  use GambarEditor;
  use SimpanBerkas;

  public string $judul = '';

  public string $tanggal_publish = '';

  public string $konten = '';

  public ?string $sampul = null;

  public $sampulBaru = null;

  public bool $kosongkanSampul = false;

  public function mount(): void
  {
    $data = Model::query()->first();

    if ($data) {
      $this->judul = (string) $data->judul;
      $this->tanggal_publish = $data->tanggal_publish ? Carbon::parse($data->tanggal_publish)->toDateString() : '';
      $this->konten = (string) $data->konten;
      $this->sampul = $data->sampul;
    } else {
      $this->judul = 'Ruang Lingkup';
      $this->tanggal_publish = now()->toDateString();
    }
  }

  public function simpan(): void
  {
    $this->validate([
      'judul' => ['required', 'string', 'max:255'],
      'tanggal_publish' => ['required', 'date'],
      'konten' => ['required', 'string'],
      'sampulBaru' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()],
    ], [], ['konten' => 'isi konten', 'sampulBaru' => 'sampul']);

    $data = Model::query()->first() ?? new Model;
    $data->fill([
      'judul' => $this->judul,
      'slug' => $data->slug ?: Str::slug($this->judul),
      'tanggal_publish' => $this->tanggal_publish,
      'konten' => $this->konten,
      'sampul' => $this->gambarAkhir($data->sampul, $this->sampulBaru, $this->kosongkanSampul, 'gambar'),
    ])->save();

    $this->sampul = $data->sampul;
    $this->reset('sampulBaru', 'kosongkanSampul');
    $this->toast('Ruang lingkup disimpan.');
  }

  public function render()
  {
    return view('livewire.admin.portal.ruang-lingkup')->title('Ruang lingkup');
  }
}
