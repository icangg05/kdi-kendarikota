@props(['infografis'])

{{-- Infografis terbaru (Beranda::INFOGRAFIS_JUMLAH, tanpa batas umur): kartu poster 4:5 dengan keterangan di bawah
     gambar (isi poster tidak tertutup), perbesar lewat lightbox. Ponsel: geser menyamping. --}}
@if ($infografis->isNotEmpty())
  <section aria-labelledby="judul-infografis" class="pb-16 lg:pb-24" x-data="galeri({ Hash: false })">
    <div class="container">
      <x-beranda.judul id="judul-infografis" judul="Infografis" aksen="Kota Kendari"
        keterangan="Ringkasan visual program dan kegiatan pemerintah kota. Ketuk poster untuk memperbesar." />

      <ul @class([
        '-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 lg:mx-0 lg:grid lg:gap-5 lg:overflow-visible lg:px-0',
        'lg:grid-cols-4' => $infografis->count() >= 4,
        'lg:grid-cols-3' => $infografis->count() < 4,
      ])>
        @foreach ($infografis as $item)
          @php($rilis = \Illuminate\Support\Carbon::parse($item->release))
          <li class="w-[72%] shrink-0 snap-start sm:w-[46%] lg:w-auto">
            <figure class="group h-full rounded-[1.75rem] bg-white p-2 ring-1 ring-black/5 transition hover:shadow-[0_18px_40px_-24px_rgb(20_22_27/0.35)]">
              <a href="{{ \App\Support\Gambar::url($item->img, 'infografis') }}" data-fancybox="infografis" data-caption="{{ $item->title }}"
                class="relative block overflow-hidden rounded-[1.35rem] bg-krem-tua">
                <img src="{{ \App\Support\Gambar::kecil($item->img, 640, 'infografis') }}" alt="{{ $item->title }}" loading="lazy"
                  class="aspect-[4/5] w-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.03]" />
                <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-tinta/75 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">
                  Perbesar <x-ikon name="arrow-up-right" class="size-3.5" />
                </span>
              </a>
              <figcaption class="px-2.5 pb-2 pt-3.5">
                <p class="line-clamp-1 font-semibold leading-snug text-tinta">{{ $item->title }}</p>
                <p class="mt-1 text-xs text-slate-500">
                  <time datetime="{{ $rilis->toDateString() }}">{{ $rilis->locale('id')->translatedFormat('j F Y') }}</time>
                </p>
              </figcaption>
            </figure>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
@endif
