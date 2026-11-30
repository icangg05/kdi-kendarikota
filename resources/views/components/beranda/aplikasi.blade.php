@props(['ringkas' => false])
@inject('portal', 'App\Support\PortalData')
@php
  $aplikasi = $portal->aplikasi();
  // Logo tampil 56–64px: thumbnail WebP 128px; diklik = gambar asli diperbesar (x-public.ikon-aplikasi).
@endphp

{{-- "Portal Aplikasi Resmi": aplikasi pilihan admin (PortalData::aplikasi), kartu bersama <x-public.kartu-aplikasi>
     (ikon di kiri; nama dan deskripsi singkat dari admin di kanan, alamat tautannya tidak ditampilkan). Tautan "Semua
     aplikasi" ke halaman /aplikasi.
     `ringkas` (halaman dalam: Kendari Kita, Direktori): judul kecil rata kiri dengan tautan "Semua aplikasi", petak
     ikon + nama selalu dua baris: 3x2 di ponsel, 4x2 mulai sm, 6x2 mulai lg (kelebihan disembunyikan per lebar). --}}
@if ($aplikasi->isNotEmpty())
  @if ($ringkas)
    <section aria-labelledby="judul-aplikasi" class="pb-16 lg:pb-24">
      <div class="container">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-2 lg:mb-6">
          <h2 id="judul-aplikasi" class="text-2xl font-light tracking-tight lg:text-[2rem]">
            Aplikasi layanan <span class="font-aksen italic text-slate-500">Pemkot Kendari</span>
          </h2>
          <a href="{{ route('aplikasi') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
            Semua aplikasi <x-ikon name="arrow-right" class="size-4" />
          </a>
        </div>
        <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4 sm:gap-3 lg:grid-cols-6">
          @foreach ($aplikasi->take(12) as $item)
            {{-- Tautan nama dibentangkan ke seluruh petak; logo di atasnya membuka gambar aslinya diperbesar. --}}
            <li x-data="galeri" @class(['relative flex h-full flex-col items-center gap-2 rounded-3xl bg-white px-2 py-4 text-center ring-1 ring-black/5 transition hover:ring-nthmain/30 sm:py-5', 'max-sm:hidden' => $loop->index >= 6, 'max-lg:hidden' => $loop->index >= 8])>
              <x-public.ikon-aplikasi :aplikasi="$item" class="flex size-14 items-center justify-center rounded-2xl bg-krem p-2 sm:size-16 sm:p-2.5" />
              <a href="{{ $item->tautanInternal() ?? $item->tautan() }}" @if ($item->tautanInternal()) wire:navigate @else target="_blank" rel="noopener" @endif title="{{ $item->keterangan }}"
                class="text-xs font-semibold leading-tight text-tinta after:absolute after:inset-0 after:rounded-3xl hover:text-nthmain focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-nthmain sm:text-sm">
                <span class="line-clamp-2 break-words">{{ $item->nama }}</span>
                @unless ($item->tautanInternal()) <span class="sr-only">(tab baru)</span> @endunless
              </a>
            </li>
          @endforeach
        </ul>
      </div>
    </section>
  @else
    <section aria-labelledby="judul-aplikasi" class="pb-16 lg:pb-24">
      <div class="container">
        <x-beranda.judul id="judul-aplikasi" tengah judul="Portal Aplikasi Resmi" aksen="Pemkot Kendari"
          keterangan="Terhubung ke aplikasi layanan Pemerintah Kota Kendari. Aplikasi luar dibuka di tab baru." />

        <ul class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 sm:gap-3 lg:grid-cols-3 lg:gap-4">
          @foreach ($aplikasi as $item)
            <li><x-public.kartu-aplikasi :aplikasi="$item" /></li>
          @endforeach
        </ul>

        <div class="mt-8 flex justify-center lg:mt-10">
          <a href="{{ route('aplikasi') }}" wire:navigate
            class="inline-flex min-h-11 items-center gap-2 rounded-full bg-main px-6 text-sm font-semibold text-white transition hover:bg-nthmain">
            Semua aplikasi <x-ikon name="arrow-right" class="size-4" />
          </a>
        </div>
      </div>
    </section>
  @endif
@endif
