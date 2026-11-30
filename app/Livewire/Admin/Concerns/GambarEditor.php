<?php

namespace App\Livewire\Admin\Concerns;

use App\Support\BatasUnggah;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Gambar yang disisipkan ke editor teks kaya (<x-admin.editor gambar>): diunggah ke $lampiranEditor oleh
 * resources/js/admin.js, lalu disimpan sebagai WebP di folder richeditor (sama dengan RichEditor Filament dulu).
 * Pakai bersama SimpanBerkas.
 */
trait GambarEditor
{
  public $lampiranEditor = null;

  public function simpanLampiranEditor(): ?string
  {
    $cek = Validator::make(
      ['gambar' => $this->lampiranEditor],
      ['gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . BatasUnggah::gambarKb()]],
      [],
      ['gambar' => 'gambar'],
    );

    if ($cek->fails()) {
      $this->lampiranEditor = null;
      $this->toast($cek->errors()->first('gambar'), 'galat');

      return null;
    }

    $path = $this->simpanGambar($this->lampiranEditor, 'richeditor');
    $this->lampiranEditor = null;

    return Storage::disk('public')->url($path);
  }
}
