@props(['judul', 'keterangan' => null, 'id' => null])

{{-- Judul seksi beranda: satu gaya untuk semua seksi. Slot opsional di kanan (tombol navigasi, tautan). --}}
<div {{ $attributes->class('mb-4 flex items-end justify-between gap-4 lg:mb-5') }}>
  <div class="min-w-0">
    <h2 @if ($id) id="{{ $id }}" @endif class="text-xl font-bold leading-tight text-slate-900 lg:text-2xl">{{ $judul }}</h2>
    @if ($keterangan)
      <p class="mt-1 text-sm text-slate-600">{{ $keterangan }}</p>
    @endif
  </div>
  @if ($slot->isNotEmpty())
    <div class="shrink-0">{{ $slot }}</div>
  @endif
</div>
