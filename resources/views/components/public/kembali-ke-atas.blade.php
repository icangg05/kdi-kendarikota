{{-- Tombol "Kembali ke atas" di kanan bawah (pasangan tombol Aksesibilitas di kiri bawah, components/public/alat-bantu).
     Muncul setelah halaman digulir kira-kira satu layar. Gulir halus, kecuali pengguna memilih kurangi gerak
     (prefers-reduced-motion) atau "Hentikan animasi" di panel Aksesibilitas. --}}
<div x-data="{ tampil: false }"
  x-init="tampil = window.scrollY > window.innerHeight * 0.8"
  x-on:scroll.window.throttle.120ms="tampil = window.scrollY > window.innerHeight * 0.8">
  <button type="button" x-show="tampil" x-cloak
    x-on:click="window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' })"
    x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none" x-transition:enter-start="translate-y-3 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-3 opacity-0"
    aria-label="Kembali ke atas" title="Kembali ke atas"
    class="fixed bottom-4 right-4 z-[990] flex size-12 items-center justify-center rounded-full bg-white text-main shadow-[0_8px_24px_-8px_rgb(23_52_84/0.55)] ring-1 ring-slate-900/10 transition hover:bg-slate-50 lg:bottom-6 lg:right-6">
    <x-ikon name="arrow-up" class="size-6" />
  </button>
</div>
