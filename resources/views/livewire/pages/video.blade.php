@inject('portal', 'App\Support\PortalData')
@php
  $kanal = $portal->setelan('yt');
@endphp

{{-- Video Kegiatan (menu Event): kisi kartu video (<x-video.kartu>, desain sama dengan beranda; terbaru dulu), pencarian
     judul, paginasi ringkas.
     Hanya gambar pratinjau yang dimuat; pemutar dibuat di modal (<x-video.pemutar>: judul, tanggal, deskripsi seperti
     YouTube) saat video dipilih dan dibuang saat ditutup (suara berhenti, tombol kembali ponsel menutup modal). --}}
<div>
  <x-kendari-kita.kerangka judul="Video" aksen="Kegiatan Kota" :keterangan="$deskripsi" href="/event/video" :menu="config('menu.event.menu')"
    :remah="[['Event', null], ['Video Kegiatan', null]]" label-nav="Halaman event" :tetangga="false" ringkas>
    <div x-data="{ putar: null, judul: '', tanggal: '', deskripsi: '' }">
      <div class="mb-8 flex flex-col gap-3 lg:mb-10 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
        <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
          <label for="cari-video" class="sr-only">Cari judul video</label>
          <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
          <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
          <input id="cari-video" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off" placeholder="Cari judul video"
            class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
        </form>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
          <p aria-live="polite"><span class="font-semibold tabular-nums text-tinta">{{ $video->total() }}</span> video{{ $kata !== '' ? ' cocok dengan “' . $kata . '”' : '' }}</p>
          @if ($kanal)
            <a href="{{ $kanal }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-1.5 font-semibold text-nthmain hover:underline">
              <x-ikon name="youtube" class="size-4" /> Kanal YouTube Pemkot Kendari <x-ikon name="external-link" class="size-3.5" /><span class="sr-only">(tab baru)</span>
            </a>
          @endif
        </div>
      </div>

      <section aria-labelledby="judul-daftar-video">
        <h2 id="judul-daftar-video" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar video kegiatan</h2>
        <div wire:loading.class="opacity-60" wire:target="cari, gotoPage, nextPage, previousPage" class="transition-opacity">
          @if ($video->isNotEmpty())
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
              @foreach ($video as $v)
                <li wire:key="video-{{ $v->id }}" class="flex">
                  <x-video.kartu :video="$v" ukuran="sedang" />
                </li>
              @endforeach
            </ul>
          @else
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
              <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="youtube" class="size-6" /></span>
              <p class="mt-4 text-balance text-lg font-semibold">{{ $kata !== '' ? 'Tidak ada video yang cocok dengan “' . $kata . '”' : 'Belum ada video kegiatan' }}</p>
              @if ($kata !== '')
                <button type="button" wire:click="$set('cari', '')" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-main px-5 text-sm font-semibold text-white hover:bg-nthmain">Hapus pencarian</button>
              @endif
            </div>
          @endif
        </div>
        <div class="mt-10 lg:mt-12">{{ $video->links('pagination.pil', ['satuan' => 'video']) }}</div>
      </section>

      <x-video.pemutar id="pemutar-video" />
    </div>
  </x-kendari-kita.kerangka>
</div>
