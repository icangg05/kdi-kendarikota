@props(['banner'])

{{-- Banner pimpinan (Slider jenis "banner" di admin), dibingkai kartu putih membulat seperti kartu foto remake. --}}
@if ($banner)
  <div class="container pb-16 lg:pb-24">
    <div class="mx-auto rounded-[2rem] bg-white p-2 ring-1 ring-black/5 lg:w-[78%] lg:p-3">
      <img src="{{ \App\Support\Gambar::url($banner->image, 'banner') }}" alt="Banner Pemerintah Kota Kendari" loading="lazy"
        class="w-full rounded-[1.5rem]" />
    </div>
  </div>
@endif
