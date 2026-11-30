@props(['youtube', 'twibbon'])
@inject('portal', 'App\Support\PortalData')
@php
  $kanal = $portal->setelan('yt');
  $utama = $youtube->first();
  $sisa = $youtube->slice(1)->values();
@endphp

{{-- Video kegiatan: 5 video pilihan admin (atau 5 terbaru), satu besar + empat kecil (<x-video.kartu>: tanggal, judul, dan
     tanggal & judul di dalam sampul di atas tirai gelap; deskripsi di modal pemutar). Hanya pratinjau gambar YouTube (±25 KB) yang dimuat; pemutar (±1 MB skrip) baru dibuat di modal saat video
     dipilih, dan dibuang lagi saat modal ditutup. Tautan "Semua video" ke halaman Video Kegiatan. --}}
@if ($youtube->isNotEmpty())
  <section aria-labelledby="judul-video" class="pb-16 lg:pb-24" x-data="{ putar: null, judul: '', tanggal: '', deskripsi: '' }">
    <div class="container">
      <x-beranda.judul id="judul-video" judul="Video" aksen="Kegiatan Kota"
        keterangan="Program dan kegiatan Pemerintah Kota Kendari. Pilih video untuk memutarnya.">
        <div class="mt-2 flex flex-wrap items-center gap-x-5">
          <a href="{{ route('video') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1.5 font-semibold text-nthmain hover:underline">
            Semua video <x-ikon name="arrow-right" class="size-4" />
          </a>
          @if ($kanal)
            <a href="{{ $kanal }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-1.5 font-semibold text-nthmain hover:underline">
              <x-ikon name="youtube" class="size-4" /> Kanal YouTube <x-ikon name="external-link" class="size-3.5" /><span class="sr-only">(tab baru)</span>
            </a>
          @endif
        </div>
      </x-beranda.judul>

      {{-- grid-cols-1 (minmax(0,1fr)): kolom tidak boleh melebar mengikuti isi di ponsel. --}}
      <div class="grid grid-cols-1 gap-3 lg:grid-cols-12 lg:gap-4">
        <x-video.kartu :video="$utama" ukuran="besar" :class="$sisa->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12'" />

        @if ($sisa->isNotEmpty())
          {{-- Desktop: ubin kecil meregang setinggi video utama (auto-rows-fr); gambarnya mengisi sisa tinggi di atas judul. --}}
          <div class="grid grid-cols-2 gap-3 lg:col-span-5 lg:auto-rows-fr lg:gap-4">
            @foreach ($sisa as $video)
              <x-video.kartu :video="$video" ukuran="kecil" isi class="lg:h-full" />
            @endforeach
          </div>
        @endif
      </div>
    </div>

    <x-video.pemutar id="pemutar-beranda" />
  </section>
@endif

{{-- Twibbon: beranda hanya menampilkan kartu bingkai (<x-twibbon.kartu>, thumbnail WebP kecil). Generatornya di halaman
     Twibbon: kartu menaut ke /all-twibbon?twibbon=KODE (kode samaran) yang langsung membuka bingkai itu, jadi beranda tidak memuat fabric
     maupun PNG bingkai berukuran besar. --}}
@if ($twibbon->isNotEmpty())
  <section aria-labelledby="judul-twibbon" class="pb-16 lg:pb-24">
    <div class="container">
      <x-beranda.judul id="judul-twibbon" judul="Twibbon" aksen="Kota Kendari"
        keterangan="Pilih bingkai, unggah foto Anda, atur posisinya, lalu unduh dan bagikan. Foto diolah di perangkat Anda.">
        <a href="/all-twibbon" wire:navigate class="mt-2 inline-flex min-h-10 items-center gap-1 font-semibold text-nthmain hover:underline">
          Semua twibbon <x-ikon name="arrow-right" class="size-4" />
        </a>
      </x-beranda.judul>

      <ul @class(['grid grid-cols-2 gap-3 lg:gap-5', 'lg:grid-cols-4' => $twibbon->count() >= 4, 'lg:grid-cols-3' => $twibbon->count() < 4])>
        @foreach ($twibbon as $item)
          <li><x-twibbon.kartu :twibbon="$item" :href="'/all-twibbon' . ($item->bingkaiTersedia() ? '?twibbon=' . $item->kodeSamaran() : '')" /></li>
        @endforeach
      </ul>
    </div>
  </section>
@endif
