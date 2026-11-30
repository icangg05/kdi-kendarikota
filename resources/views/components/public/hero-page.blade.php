@props(['title', 'description' => null, 'breadcrumb' => []])
@inject('portal', 'App\Support\PortalData')

@php
  $kata = explode(' ', trim($title));
  $kataAkhir = array_pop($kata);
  $gambar = $portal->heroPageImage()?->image;
@endphp

{{-- Header halaman dalam: gambar latar, breadcrumb, judul (kata terakhir biru), deskripsi. --}}
<section class="relative h-[380px] bg-cover bg-center"
  style="background-image: url('{{ \App\Support\Gambar::url($gambar, 'slider') }}')">
  <div class="z-10 absolute inset-0 bg-black/60"></div>
  <div class="z-20 relative container pt-24 lg:pt-32">
    <nav aria-label="breadcrumb">
      <ol class="flex flex-wrap items-center gap-1.5 break-words sm:gap-2.5">
        <li class="inline-flex items-center gap-1.5">
          <span class="text-xs lg:text-sm text-white font-light">Beranda</span>
        </li>
        @foreach ($breadcrumb as $item)
          <li role="presentation" aria-hidden="true" class="text-white/70">
            <x-ikon name="chevron-right" class="w-3.5 h-3.5" />
          </li>
          <li class="inline-flex items-center gap-1.5">
            <span @class(['text-xs lg:text-sm font-light', 'text-white/80' => $loop->last, 'text-white' => ! $loop->last])
              @if ($loop->last) aria-current="page" @endif>{{ $item }}</span>
          </li>
        @endforeach
      </ol>
    </nav>

    <h1 class="mt-7 lg:mt-10 mb-2 lg:mb-4 text-start tracking-wide uppercase text-base sm:text-xl md:text-3xl lg:text-2xl font-extrabold text-white animate-muncul">
      {{ implode(' ', $kata) }} <span class="text-blue-400">{{ $kataAkhir }}</span><span
        class="ml-1 inline-block rounded-sm w-[4px] h-4 md:h-6 lg:h-5 bg-blue-500 align-middle animate-kedip"></span>
    </h1>

    @if ($description)
      <p class="font-light text-xs lg:text-sm text-slate-200 max-w-xl">{{ $description }}</p>
    @endif
  </div>
</section>
