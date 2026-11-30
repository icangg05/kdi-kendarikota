{{-- Editor teks kaya (TipTap, resources/js/admin/editor.js). Simpan isi ke properti Livewire $model (HTML). Dengan
     `gambar`, komponen perlu App\Livewire\Admin\Concerns\GambarEditor. Beri wire:key berbeda per data. --}}
@props(['model', 'gambar' => false, 'placeholder' => 'Tulis isi di sini…', 'id' => null])
<div class="adm-editor" x-data="editorTeks({ isi: $wire.entangle('{{ $model }}'), placeholder: @js($placeholder), gambar: @js($gambar) })" {{ $attributes }}>
  <div class="adm-editor__alat" role="toolbar" aria-label="Format teks">
    <button type="button" x-on:click="jalankan('bold')" x-bind:aria-pressed="!!aktif.bold" aria-label="Tebal" title="Tebal"><x-ikon name="bold" /></button>
    <button type="button" x-on:click="jalankan('italic')" x-bind:aria-pressed="!!aktif.italic" aria-label="Miring" title="Miring"><x-ikon name="italic" /></button>
    <button type="button" x-on:click="jalankan('underline')" x-bind:aria-pressed="!!aktif.underline" aria-label="Garis bawah" title="Garis bawah"><x-ikon name="underline" /></button>
    <button type="button" x-on:click="jalankan('strike')" x-bind:aria-pressed="!!aktif.strike" aria-label="Coret" title="Coret"><x-ikon name="strikethrough" /></button>
    <span class="adm-editor__pisah" aria-hidden="true"></span>
    <button type="button" x-on:click="jalankan('h2')" x-bind:aria-pressed="!!aktif.h2" aria-label="Judul" title="Judul"><x-ikon name="heading-2" /></button>
    <button type="button" x-on:click="jalankan('h3')" x-bind:aria-pressed="!!aktif.h3" aria-label="Subjudul" title="Subjudul"><x-ikon name="heading-3" /></button>
    <button type="button" x-on:click="jalankan('bulletList')" x-bind:aria-pressed="!!aktif.bulletList" aria-label="Daftar berbutir" title="Daftar berbutir"><x-ikon name="list" /></button>
    <button type="button" x-on:click="jalankan('orderedList')" x-bind:aria-pressed="!!aktif.orderedList" aria-label="Daftar bernomor" title="Daftar bernomor"><x-ikon name="list-ordered" /></button>
    <button type="button" x-on:click="jalankan('blockquote')" x-bind:aria-pressed="!!aktif.blockquote" aria-label="Kutipan" title="Kutipan"><x-ikon name="text-quote" /></button>
    <button type="button" x-on:click="jalankan('codeBlock')" x-bind:aria-pressed="!!aktif.codeBlock" aria-label="Blok kode" title="Blok kode"><x-ikon name="code-xml" /></button>
    <button type="button" x-on:click="tautan()" x-bind:aria-pressed="!!aktif.link" aria-label="Tautan" title="Tautan"><x-ikon name="link" /></button>
    @if ($gambar)
      <label class="adm-editor__unggah" title="Sisipkan gambar">
        <button type="button" x-on:click="$refs.berkas.click()" x-bind:disabled="mengunggah" aria-label="Sisipkan gambar"><x-ikon name="image-plus" /></button>
        <input type="file" x-ref="berkas" class="adm-sr" accept="image/png,image/jpeg,image/webp" x-on:change="unggahGambar($event)" tabindex="-1">
      </label>
    @endif
    <span class="adm-editor__pisah" aria-hidden="true"></span>
    <button type="button" x-on:click="jalankan('undo')" x-bind:disabled="!aktif.undo" aria-label="Urungkan" title="Urungkan"><x-ikon name="undo-2" /></button>
    <button type="button" x-on:click="jalankan('redo')" x-bind:disabled="!aktif.redo" aria-label="Ulangi" title="Ulangi"><x-ikon name="redo-2" /></button>
  </div>
  <div class="adm-editor__isi" wire:ignore>
    <div x-ref="isi" @if ($id) id="{{ $id }}" @endif></div>
  </div>
</div>
