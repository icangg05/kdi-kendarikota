{{-- Satu isian form: label, kontrol (slot), bantuan, pesan galat dari validasi Livewire. `maks` (butuh `untuk`) menampilkan
     penghitung karakter "n/maks" di kanan atas, sebaris label (Alpine hitungKarakter di resources/js/admin.js); pasang
     maxlength yang sama dan aria-describedby="{untuk}-hitung" pada kontrolnya. --}}
@props(['label' => null, 'untuk' => null, 'galat' => null, 'bantuan' => null, 'wajib' => false, 'opsional' => false, 'maks' => null])
@php($galat ??= $untuk)
<div {{ $attributes->class(['adm-isian', 'galat' => $galat && $errors->has($galat)]) }}>
  @if ($label)
    <label class="adm-label" @if ($untuk) for="{{ $untuk }}" @endif>
      {{ $label }}@if ($wajib)<span class="wajib" aria-hidden="true">*</span>@endif
      @if ($opsional) <small>(opsional)</small>@endif
    </label>
  @endif
  @if ($maks && $untuk)
    {{-- wire:ignore: angka dikelola Alpine, tidak ditimpa saat Livewire memperbarui halaman. --}}
    <span id="{{ $untuk }}-hitung" class="adm-hitung" wire:ignore x-data="hitungKarakter(@js($untuk), {{ (int) $maks }})" x-effect="dariWire()" :class="kelas">
      <span x-text="panjang">0</span>/{{ (int) $maks }}<span class="adm-sr"> karakter</span>
    </span>
  @endif
  {{ $slot }}
  @if ($bantuan)
    <p class="adm-bantuan">{{ $bantuan }}</p>
  @endif
  @if ($galat)
    @error($galat)
      <p class="adm-galat" id="{{ $untuk }}-galat"><x-ikon name="circle-alert" /> {{ $message }}</p>
    @enderror
  @endif
</div>
