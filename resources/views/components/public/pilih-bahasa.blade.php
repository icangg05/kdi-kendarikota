@props(['terang' => false])

{{-- Pilihan bahasa ID/EN lewat Google Translate (Alpine "terjemah" di resources/js/app.js). Skrip Google baru dimuat
     saat warga memilih EN; kembali ke ID menghapus kuki terjemahan lalu memuat ulang halaman.
     `terang` = gaya di atas latar terang (drawer menu ponsel); bawaan = di atas navbar navy.
     notranslate: label tombol tidak ikut diterjemahkan. --}}
<div x-data="terjemah" role="group" aria-label="Pilih bahasa" translate="no"
  {{ $attributes->class([
    'notranslate inline-flex items-center rounded-full p-1',
    'bg-white/10 ring-1 ring-white/15' => ! $terang,
    'bg-white ring-1 ring-black/10' => $terang,
  ]) }}>
  @foreach (['id' => 'ID', 'en' => 'EN'] as $kode => $label)
    <button type="button" x-on:click="pilih('{{ $kode }}')" :aria-pressed="bahasa === '{{ $kode }}'" :disabled="memuat"
      lang="{{ $kode }}" title="{{ $kode === 'id' ? 'Bahasa Indonesia' : 'English (Google Translate)' }}"
      :class="bahasa === '{{ $kode }}' ? '{{ $terang ? 'bg-main text-white' : 'bg-white text-main' }}' : '{{ $terang ? 'text-slate-600 hover:text-main' : 'text-white/80 hover:text-white' }}'"
      class="inline-flex h-8 min-w-9 items-center justify-center rounded-full px-2.5 text-xs font-semibold transition disabled:opacity-60">
      {{ $label }}
    </button>
  @endforeach
  <span x-show="galat" x-cloak role="status" class="sr-only">Terjemahan belum bisa dimuat. Coba lagi sebentar.</span>
</div>
