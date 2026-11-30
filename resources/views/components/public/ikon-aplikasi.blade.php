@props(['aplikasi'])

{{-- Logo aplikasi di portal: thumbnail WebP 128px (tajam di layar 2x). Bila berkas asli ada, logo menjadi tombol perbesar
     (Fancybox) yang membuka gambar aslinya; taruh di dalam elemen x-data="galeri", di atas tautan kartu (z-10). Bila
     thumbnail gagal dimuat di peramban, beralih ke gambar asli lalu ikon bawaan (data-cadangan + onerror inline, tetap
     jalan meski gagal sebelum JS portal termuat). Atribut (kelas petak logo) dipasang di pembungkus: <a> atau <span>. --}}
@use('App\Support\Gambar')
@php
  $path = $aplikasi->icon;
  $kecil = Gambar::kecil($path, 128, 'aplikasi');
  $asli = Gambar::ada($path) ? Gambar::url($path, 'aplikasi') : null;
  $cadangan = collect([$asli, Gambar::bawaan('aplikasi')])->filter()->unique()->reject(fn ($url) => $url === $kecil)->values();
@endphp

@if ($asli)
  <a href="{{ $asli }}" data-fancybox="aplikasi" data-type="image" data-caption="{{ $aplikasi->nama }}" aria-label="Perbesar logo {{ $aplikasi->nama }}"
    {{ $attributes->class(['relative z-10 cursor-zoom-in transition hover:ring-2 hover:ring-nthmain/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain']) }}>
@else
  <span {{ $attributes }}>
@endif
    <img src="{{ $kecil }}" alt="" width="128" height="128" loading="lazy" decoding="async"
      @if ($cadangan->isNotEmpty())
        data-cadangan="{{ $cadangan->toJson(JSON_UNESCAPED_SLASHES) }}"
        onerror="var c = JSON.parse(this.dataset.cadangan || '[]'), u = c.shift(); this.dataset.cadangan = JSON.stringify(c); if (u) { this.src = u } else { this.onerror = null }"
      @endif
      class="max-h-full max-w-full object-contain" />
@if ($asli)
  </a>
@else
  </span>
@endif
