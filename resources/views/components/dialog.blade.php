@props(['buka', 'lebar' => 'max-w-3xl', 'judul' => null])

{{-- Dialog modal (padanan Radix Dialog). `buka` = nama variabel Alpine yang mengontrol tampil/tutup.
     `lebar` = kelas max-w-* (lewat prop, karena max-w di `class` kalah urutan CSS dari bawaan).
     `judul` = id elemen judul di dalam dialog (aria-labelledby), agar pembaca layar menyebut nama dialognya.
     x-trap.noscroll: fokus pindah ke dalam dialog dan tertahan di sana selama terbuka, halaman di belakang tidak
     ikut tergulir; saat ditutup fokus kembali ke tombol pembukanya.
     x-kembali-tutup: tombol kembali ponsel/peramban menutup dialog, bukan meninggalkan halaman. --}}
<template x-teleport="body">
  <div x-show="{{ $buka }}" x-cloak x-kembali-tutup="{{ $buka }}" x-on:keydown.escape.window="{{ $buka }} = false" class="relative z-[99999990]" role="dialog" aria-modal="true"
    @if ($judul) aria-labelledby="{{ $judul }}" @endif>
    <div x-show="{{ $buka }}" x-transition.opacity x-on:click="{{ $buka }} = false" class="fixed inset-0 z-[99999990] bg-black/80"></div>
    <div x-show="{{ $buka }}" x-trap.noscroll="{{ $buka }}" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
      {{ $attributes->class(['fixed left-[50%] top-[50%] z-[999999999] grid w-full translate-x-[-50%] translate-y-[-50%] gap-4 border bg-background p-6 shadow-lg sm:rounded-lg', $lebar]) }}>
      {{ $slot }}
      {{-- Area tekan 40px; ikon tetap di posisi lama (16px dari sudut). --}}
      <button type="button" x-on:click="{{ $buka }} = false" aria-label="Tutup"
        class="absolute right-1 top-1 flex size-10 items-center justify-center rounded-full opacity-70 transition-opacity hover:opacity-100">
        <x-ikon name="x" class="h-4 w-4" />
      </button>
    </div>
  </div>
</template>
