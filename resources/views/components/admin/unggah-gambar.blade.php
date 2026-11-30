{{-- Pilih gambar dengan pratinjau dan kemajuan unggah. `berkas` = upload sementara Livewire, `sekarang` = URL gambar
     tersimpan (atau `path` di disk public; berkas yang hilang dari disk dianggap kosong), `hapus` = nama properti boolean
     untuk mengosongkan gambar (opsional). `bentuk`: null (16:10), persegi, potret, atau utuh (rasio bebas, gambar tidak
     dipotong). --}}
@props(['model', 'berkas' => null, 'sekarang' => null, 'path' => null, 'bentuk' => null, 'hapus' => null, 'dihapus' => false, 'bantuan' => null, 'maksMb' => null])
@php
  if ($sekarang === null && filled($path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
    $sekarang = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
  }

  $maksMb ??= \App\Support\BatasUnggah::gambarMb();
  $pratinjau = null;
  if ($berkas && method_exists($berkas, 'isPreviewable') && $berkas->isPreviewable()) {
    $pratinjau = $berkas->temporaryUrl();
  }
  $pratinjau ??= $dihapus ? null : $sekarang;
  $id = $attributes->get('id', str_replace('.', '-', $model));
@endphp
<div class="adm-unggah" x-data="{ kemajuan: null }" x-on:livewire-upload-start="kemajuan = 0" x-on:livewire-upload-progress="kemajuan = $event.detail.progress"
  x-on:livewire-upload-finish="kemajuan = null" x-on:livewire-upload-error="kemajuan = null">
  <div @class(['adm-unggah__pratinjau', 'adm-unggah__pratinjau--' . $bentuk => $bentuk])>
    @if ($pratinjau)
      <img src="{{ $pratinjau }}" alt="Pratinjau gambar">
    @else
      <x-ikon name="image-plus" />
    @endif
  </div>
  <div class="adm-unggah__sisi">
    <div class="adm-unggah__baris">
      <label class="adm-tombol adm-tombol--sekunder adm-tombol--kecil">
        <x-ikon name="upload" /> {{ $pratinjau ? 'Ganti gambar' : 'Pilih gambar' }}
        <input type="file" id="{{ $id }}" class="adm-sr" accept="image/png,image/jpeg,image/webp" wire:model="{{ $model }}">
      </label>
      @if ($hapus && $pratinjau && ! $berkas)
        <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" wire:click="$set('{{ $hapus }}', true)">
          <x-ikon name="trash-2" /> Kosongkan
        </button>
      @endif
      @if ($berkas)
        <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" wire:click="$set('{{ $model }}', null)">Batal ganti</button>
      @endif
    </div>
    <div class="adm-kemajuan" x-show="kemajuan !== null" x-cloak><span x-bind:style="`width: ${kemajuan}%`"></span></div>
    <p class="adm-bantuan">{{ $bantuan ?? "JPG, PNG, atau WebP, paling besar {$maksMb} MB. Disimpan sebagai WebP terkompres." }}</p>
  </div>
</div>
