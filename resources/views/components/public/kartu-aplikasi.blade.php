@props(['aplikasi'])

{{-- Kartu satu aplikasi layanan (halaman Aplikasi, seksi Portal Aplikasi beranda, Akses Cepat lama). Dunia beranda: putih
     membulat, petak ikon krem. Di bawah nama tampil deskripsi singkat (kolom "Deskripsi singkat" di admin), bukan alamat
     tautannya. Seluruh kartu adalah tautan (tautan nama dibentangkan ke seluruh kartu, after:inset-0); logo di atasnya
     (z-10) membuka gambar aslinya diperbesar (x-public.ikon-aplikasi, Fancybox lewat galeri). Aplikasi luar dibuka di tab
     baru (panah serong); tautan ke portal ini sendiri (mis. PPID) dibuka di tab yang sama lewat wire:navigate (panah
     lurus). --}}
@php
  $internal = $aplikasi->tautanInternal();
  $adaDeskripsi = filled($aplikasi->keterangan);
@endphp

<div x-data="galeri"
  {{ $attributes->class(['group relative flex h-full gap-3 rounded-3xl bg-white p-3 ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgb(20_22_27/0.35)] hover:ring-nthmain/30 motion-reduce:hover:translate-y-0 sm:gap-4 sm:p-5', 'items-start' => $adaDeskripsi, 'items-center' => ! $adaDeskripsi]) }}>
  {{-- Logo diperbesar (56px ponsel, 64px desktop) dalam petak krem: thumbnail WebP; diklik = gambar asli diperbesar. --}}
  <x-public.ikon-aplikasi :aplikasi="$aplikasi" class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-krem p-2 sm:size-16 sm:p-2.5" />
  <span @class(['min-w-0 flex-1', 'pt-1 sm:pt-1.5' => $adaDeskripsi])>
    <a href="{{ $internal ?? $aplikasi->tautan() }}" @if ($internal) wire:navigate @else target="_blank" rel="noopener" @endif
      class="flex items-start gap-1 text-sm font-semibold leading-snug text-tinta transition-colors after:absolute after:inset-0 after:rounded-3xl group-hover:text-nthmain focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-nthmain sm:text-base">
      <span class="break-words">{{ $aplikasi->nama }}</span>
      <x-ikon :name="$internal ? 'arrow-right' : 'arrow-up-right'" class="mt-[0.2em] size-3.5 shrink-0 text-slate-500 transition group-hover:text-nthmain" />
      @unless ($internal)
        <span class="sr-only">(tab baru)</span>
      @endunless
    </a>
    @if ($adaDeskripsi)
      <span class="mt-1 line-clamp-2 block text-xs leading-snug text-slate-600 sm:text-sm">{{ $aplikasi->keterangan }}</span>
    @endif
  </span>
</div>
