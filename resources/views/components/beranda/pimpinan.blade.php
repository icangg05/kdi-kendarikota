@props(['pejabat'])

@php
  // Urut jabatan.sort (Beranda.php): dua teratas Wali Kota (jabatan 1) dan Wakil Wali Kota (jabatan 2).
  $pimpinan = $pejabat->take(2);
  $lainnya = $pejabat->slice(2)->take(10);
  $profil = [1 => '/profil/walikota', 2 => '/profil/wakil-walikota'];
@endphp

{{-- Pimpinan (gaya remake; di beranda tepat setelah "Pilih Layanan Anda"): teks di kiri, potret Wali Kota & Wakil di kanan, lalu baris pejabat lainnya.
     Nama dan jabatan selalu tertulis (PRODUCT.md "Resmi berarti akurat"). --}}
@if ($pimpinan->isNotEmpty())
  {{-- Foto bisa diperbesar (lightbox, Alpine "galeri"), tanpa label di atas gambar. --}}
  <section aria-labelledby="judul-pimpinan" class="pb-16 lg:pb-24" x-data="galeri({ Hash: false })">
    <div class="container">
      <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
          <h2 id="judul-pimpinan" class="text-balance text-[2rem] font-light leading-[1.05] tracking-tight text-tinta lg:text-[3.25rem]">
            Pemerintah <span class="font-aksen italic text-slate-500">Kota Kendari.</span>
          </h2>
          <p class="mt-5 max-w-md text-sm leading-relaxed text-slate-600 lg:text-base">
            Wali Kota dan Wakil Wali Kota Kendari beserta jajaran pejabat pemerintah kota. Kenali profil pimpinan serta visi
            dan misi pembangunan Kota Kendari.
          </p>
          <div class="mt-7 flex flex-wrap gap-2">
            <a href="/profil/visi-misi" wire:navigate
              class="inline-flex min-h-11 items-center gap-2 rounded-full bg-main px-5 text-sm font-semibold text-white transition hover:bg-nthmain">
              Visi & Misi <x-ikon name="arrow-right" class="size-4" />
            </a>
            <a href="/profil/pejabat-pemerintah" wire:navigate
              class="inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold text-tinta ring-1 ring-black/15 transition hover:bg-white">
              Semua pejabat
            </a>
          </div>
        </div>

        <ul class="grid grid-cols-2 gap-3 sm:gap-5 lg:col-span-7">
          @foreach ($pimpinan as $item)
            @php($tautan = $profil[$item->jabatan_id] ?? null)
            <li @class(['lg:mt-12' => $loop->last && $pimpinan->count() > 1])>
              @php($adaFoto = \App\Support\Gambar::ada($item->foto))
              <figure>
                {{-- Foto tidak ada: gambar default, tanpa lightbox (<a> tanpa href tidak bisa difokus/diklik). --}}
                <a @if ($adaFoto) href="{{ asset('storage/' . $item->foto) }}" data-fancybox="pimpinan" data-caption="{{ $item->nama }}{{ $item->jabatan?->nama ? ' · ' . $item->jabatan->nama : '' }}" @endif
                  @class(['group relative block overflow-hidden rounded-[2rem] bg-gradient-to-b from-white to-krem-tua ring-1 ring-black/5', 'cursor-zoom-in' => $adaFoto])>
                  <img src="{{ \App\Support\Gambar::kecil($item->foto, 720, 'pejabat') }}" alt="Foto {{ $item->nama }}" loading="lazy"
                    class="aspect-[4/5] w-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.03]" />
                  @if ($item->jabatan?->nama)
                    <span class="absolute bottom-3 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-tinta/85 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur sm:text-xs">{{ $item->jabatan->nama }}</span>
                  @endif
                </a>
                <figcaption class="mt-3 text-center text-sm font-semibold leading-snug text-tinta sm:text-base">
                  @if ($tautan)
                    <a href="{{ $tautan }}" wire:navigate class="hover:underline">{{ $item->nama }}</a>
                  @else
                    {{ $item->nama }}
                  @endif
                </figcaption>
              </figure>
            </li>
          @endforeach
        </ul>
      </div>

      @if ($lainnya->isNotEmpty())
        <div class="mt-14 lg:mt-20">
          <div class="mb-4 flex items-end justify-between gap-4">
            <h3 class="text-lg font-semibold text-tinta">Pejabat pemerintah</h3>
            <a href="/profil/pejabat-pemerintah" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
              Semua pejabat <x-ikon name="arrow-right" class="size-4" />
            </a>
          </div>
          <ul class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [mask-image:linear-gradient(to_right,#000_calc(100%-3rem),transparent)] lg:mx-0 lg:px-0">
            @foreach ($lainnya as $item)
              <li class="w-40 shrink-0 snap-start lg:w-44">
                @php($adaFoto = \App\Support\Gambar::ada($item->foto))
                <figure class="h-full rounded-3xl bg-white p-2 ring-1 ring-black/5">
                  <a @if ($adaFoto) href="{{ asset('storage/' . $item->foto) }}" data-fancybox="pejabat" data-caption="{{ $item->nama }}{{ $item->jabatan?->nama ? ' · ' . $item->jabatan->nama : '' }}" @endif
                    @class(['group block overflow-hidden rounded-2xl bg-krem-tua', 'cursor-zoom-in' => $adaFoto])>
                    <img src="{{ \App\Support\Gambar::kecil($item->foto, 400, 'pejabat') }}" alt="Foto {{ $item->nama }}" loading="lazy"
                      class="aspect-[4/5] w-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.04]" />
                  </a>
                  <figcaption class="px-1.5 pb-1.5 pt-2.5">
                    <p class="line-clamp-2 text-sm font-semibold leading-tight text-tinta">{{ $item->nama }}</p>
                    @if ($item->jabatan?->nama)
                      <p class="mt-0.5 line-clamp-2 text-xs text-slate-600">{{ $item->jabatan->nama }}</p>
                    @endif
                  </figcaption>
                </figure>
              </li>
            @endforeach
            <li class="w-40 shrink-0 snap-start lg:w-44">
              <a href="/profil/pejabat-pemerintah" wire:navigate
                class="flex h-full min-h-48 flex-col items-center justify-center gap-3 rounded-3xl bg-white/60 p-4 text-center text-sm font-semibold text-nthmain ring-1 ring-black/5 transition hover:bg-white">
                <span class="flex size-11 items-center justify-center rounded-full bg-krem"><x-ikon name="arrow-right" class="size-5" /></span>
                Semua pejabat
              </a>
            </li>
          </ul>
        </div>
      @endif
    </div>
  </section>
@endif
