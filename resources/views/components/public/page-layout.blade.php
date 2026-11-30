@props([
  'title',
  'description' => 'Pemerintah Daerah Kota Kendari',
  'breadcrumb' => null,
  'aksesCepat' => true,
])

{{-- Kerangka halaman dalam (pengganti Layouts/PageLayout.tsx). Breadcrumb & deskripsi dikirim dari halaman. --}}
<x-public.hero-page :title="$title" :description="$description ?: $title" :breadcrumb="$breadcrumb ?? [$title]" />

<div class="relative pb-8 bg-bottom bg-cover" style="background-image: url('/img/tesktur.jpg')">
  <div class="absolute inset-0 bg-gradient-to-b from-white/100 via-white/0 to-white/100"></div>
  <div class="px-2 lg:px-0 relative z-20 -translate-y-20 lg:-translate-y-12">
    {{ $slot }}
  </div>
</div>

@if ($aksesCepat)
  <div class="container">
    <x-public.sub-domain />
  </div>
@endif
