@props([
  'twibbon',        // App\Models\Twibbon
  'href' => null,   // tautan (beranda: /all-twibbon?twibbon=KODE); null = tombol (halaman Twibbon, membuka generator)
])

{{-- Kartu bingkai twibbon (beranda & halaman Twibbon): thumbnail WebP kecil (bukan PNG asli ±1 MB) di atas gradasi krem,
     judul satu baris, pil "Buat". Bingkai yang berkasnya belum ada di server tidak bisa dibuat (keterangan, bukan pil). --}}
@php
  $data = $twibbon->dataGenerator();
  $kecil = \App\Support\Gambar::kecil($twibbon->img, 240, 'twibbon');
  $sedang = \App\Support\Gambar::kecil($twibbon->img, 480, 'twibbon');
  $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @else type="button" @disabled(! $data['tersedia']) @endif
  {{ $attributes->class('group flex h-full w-full flex-col rounded-[1.75rem] bg-white p-2 text-left ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgb(23_52_84/0.4)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-none motion-reduce:hover:translate-y-0') }}>
  <span class="block overflow-hidden rounded-[1.35rem] bg-gradient-to-br from-krem-tua to-[#DCE8F5]">
    <img src="{{ $sedang }}" srcset="{{ $kecil }} 240w, {{ $sedang }} 480w" sizes="(min-width: 1280px) 280px, (min-width: 1024px) 30vw, 46vw"
      alt="Bingkai twibbon {{ $data['judul'] }}" width="480" height="480" loading="lazy" decoding="async"
      @class(['aspect-square w-full object-contain transition duration-500 motion-safe:group-hover:scale-[1.03]', 'opacity-60 grayscale' => ! $data['tersedia']]) />
  </span>
  <span class="flex flex-1 flex-col items-start gap-2 px-2 pb-1.5 pt-3 sm:flex-row sm:justify-between sm:px-2.5">
    <span class="line-clamp-1 text-sm font-semibold leading-snug text-tinta sm:text-base">{{ $data['judul'] }}</span>
    @if ($data['tersedia'])
      <span class="mt-auto inline-flex shrink-0 items-center gap-1 rounded-full bg-main px-3 py-1.5 text-xs font-semibold text-white transition group-hover:bg-nthmain sm:mt-0">
        Buat <x-ikon name="arrow-right" class="size-3.5" />
      </span>
    @else
      <span class="mt-auto shrink-0 text-xs font-medium text-slate-500 sm:mt-0">Bingkai belum tersedia</span>
    @endif
  </span>
</{{ $tag }}>
