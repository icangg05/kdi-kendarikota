@props(['popup'])

@php
  $luar = $popup->tautanLuar();
  // Situs lain: tab baru. Dalam situs: wire:navigate (modal-kembali.js menutup popup & merapikan riwayatnya dulu).
  $atributTautan = $luar ? 'target="_blank" rel="noopener"' : 'wire:navigate';
@endphp

{{-- Popup informasi beranda (kelola di /admin/popup). Kapan muncul: Alpine "popupBeranda" di resources/js/app.js
     (saat beranda dibuka, dimuat ulang, atau dituju lewat menu, lalu jeda Popup::JEDA_MENIT menit; tidak lewat tombol kembali
     dan tidak saat dibuka menuju bagian tertentu, mis. /#kontak).
     Gambar bisa diklik bila ada tautan; tautan situs lain dibuka di tab baru, tautan dalam situs memakai wire:navigate.
     Pola dialog sama dengan <x-dialog>: fokus tertahan di dalam, Esc / klik latar / tombol kembali ponsel menutup. --}}
<div x-data="popupBeranda({ versi: @js($popup->versi()), jedaMenit: {{ \App\Models\Popup::JEDA_MENIT }} })">
  <template x-teleport="body">
    <div x-show="buka" x-cloak x-kembali-tutup="buka" x-on:keydown.escape.window="buka = false"
      class="fixed inset-0 z-[99999990] flex items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="popup-beranda-judul">
      <div x-show="buka" x-transition.opacity x-on:click="buka = false" class="absolute inset-0 bg-tinta/40 backdrop-blur-md"></div>

      <div x-show="buka" x-trap.noscroll="buka"
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        class="relative flex max-h-full flex-col items-center gap-3">
        {{-- Judul (isi gambar) untuk pembaca layar; gambarnya sendiri dekoratif supaya tidak dibacakan dua kali. --}}
        <h2 id="popup-beranda-judul" class="sr-only">{{ $popup->judul }}</h2>

        {{-- Tombol tutup di atas pojok kanan gambar, di luar poster supaya tidak menutupi isinya; lebih dulu di urutan
             fokus; area tekan 44px. Gayanya sama dengan tombol "Lihat selengkapnya". --}}
        <button type="button" x-on:click="buka = false" aria-label="Tutup"
          class="flex size-11 shrink-0 items-center justify-center self-end rounded-full bg-white text-main transition hover:bg-krem focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
          <x-ikon name="x" class="size-5" />
        </button>

        <div class="relative overflow-hidden rounded-[28px] bg-white shadow-[0_24px_56px_-24px_rgba(23,52,84,0.45)]">
          @if (filled($popup->tautan))
            <a href="{{ $popup->tautan }}" {!! $atributTautan !!} class="block focus-visible:outline-none" tabindex="-1" aria-hidden="true">
          @endif
          {{-- 12.5rem = jarak tepi layar + tombol tutup + tombol "Lihat selengkapnya" + dua celah, dengan sedikit sisa.
               Versi WebP 1200px: tampilan paling besar sekitar 590×736 (46rem), cukup tajam di layar 2x; berkas asli
               (bisa 1920×2400, ±200 KB) tidak ikut diunduh saat beranda dibuka. --}}
          <img src="{{ \App\Support\Gambar::kecil($popup->gambar, 1200, 'sampul') }}" alt="" decoding="async"
            class="block h-auto w-auto max-w-full max-h-[min(calc(100dvh_-_12.5rem),46rem)]">
          @if (filled($popup->tautan))
            </a>
          @endif
        </div>

        @if (filled($popup->tautan))
          <a href="{{ $popup->tautan }}" {!! $atributTautan !!}
            class="group inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-6 text-sm font-semibold text-main transition hover:bg-krem focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Lihat selengkapnya
            <x-ikon :name="$luar ? 'external-link' : 'arrow-right'" class="size-4 transition motion-safe:group-hover:translate-x-0.5" />
          </a>
        @endif
      </div>
    </div>
  </template>
</div>
