{{-- Pilih dokumen (PDF/ZIP/...) dengan nama berkas dan kemajuan unggah. `sekarang` = path berkas tersimpan di disk public. --}}
@props(['model', 'berkas' => null, 'sekarang' => null, 'terima' => '.pdf', 'bantuan' => null, 'hapus' => null, 'dihapus' => false])
@php
  $id = $attributes->get('id', str_replace('.', '-', $model));
  $adaSekarang = filled($sekarang) && ! $dihapus;
  $urlSekarang = $adaSekarang ? (preg_match('~^https?://~', $sekarang) ? $sekarang : \Illuminate\Support\Facades\Storage::disk('public')->url($sekarang)) : null;
@endphp
<div class="adm-unggah" x-data="{ kemajuan: null }" x-on:livewire-upload-start="kemajuan = 0" x-on:livewire-upload-progress="kemajuan = $event.detail.progress"
  x-on:livewire-upload-finish="kemajuan = null" x-on:livewire-upload-error="kemajuan = null">
  <div class="adm-unggah__sisi">
    @if ($berkas && method_exists($berkas, 'getClientOriginalName'))
      <span class="adm-unggah__nama"><x-ikon name="file-up" /> {{ \Illuminate\Support\Str::limit($berkas->getClientOriginalName(), 70) }}</span>
    @elseif ($adaSekarang)
      <a href="{{ $urlSekarang }}" target="_blank" rel="noopener" class="adm-unggah__nama adm-tautan-berkas"><x-ikon name="file-text" /> {{ \Illuminate\Support\Str::limit(basename($sekarang), 70) }}</a>
    @else
      <span class="adm-unggah__nama"><x-ikon name="file-text" /> Belum ada berkas</span>
    @endif
    <div class="adm-unggah__baris">
      <label class="adm-tombol adm-tombol--sekunder adm-tombol--kecil">
        <x-ikon name="upload" /> {{ $adaSekarang || $berkas ? 'Ganti berkas' : 'Pilih berkas' }}
        <input type="file" id="{{ $id }}" class="adm-sr" accept="{{ $terima }}" wire:model="{{ $model }}">
      </label>
      @if ($hapus && $adaSekarang && ! $berkas)
        <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" wire:click="$set('{{ $hapus }}', true)"><x-ikon name="trash-2" /> Kosongkan</button>
      @endif
      @if ($berkas)
        <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" wire:click="$set('{{ $model }}', null)">Batal ganti</button>
      @endif
    </div>
    <div class="adm-kemajuan" x-show="kemajuan !== null" x-cloak><span x-bind:style="`width: ${kemajuan}%`"></span></div>
    @if ($bantuan)
      <p class="adm-bantuan">{{ $bantuan }}</p>
    @endif
  </div>
</div>
