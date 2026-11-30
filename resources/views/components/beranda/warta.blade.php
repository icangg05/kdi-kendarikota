@props(['pengumuman', 'infoBaru' => 0])

{{-- "Warta & Pengumuman Daerah" (gaya remake): dua tab. Berita terkini (portal berita + widget Komdigi) dan pengumuman
     (data dari Beranda.php; yang pertama juga tampil di hero). Agenda punya seksi sendiri (components/beranda/agenda). --}}
<section id="warta" aria-labelledby="judul-warta" class="scroll-mt-24 pb-16 lg:pb-24" x-data="{ tab: 'berita' }">
  <div class="container">
    <x-beranda.judul id="judul-warta" judul="Warta &" aksen="Pengumuman Daerah">
      <div role="tablist" aria-label="Jenis informasi" class="inline-flex rounded-full bg-white p-1 ring-1 ring-black/5">
        <button type="button" role="tab" id="tab-berita" aria-controls="panel-berita" :aria-selected="tab === 'berita'"
          x-on:click="tab = 'berita'" :class="tab === 'berita' ? 'bg-main text-white' : 'text-slate-600 hover:text-main'"
          class="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold transition">Berita terkini</button>
        <button type="button" role="tab" id="tab-pengumuman" aria-controls="panel-pengumuman" :aria-selected="tab === 'pengumuman'"
          x-on:click="tab = 'pengumuman'" :class="tab === 'pengumuman' ? 'bg-main text-white' : 'text-slate-600 hover:text-main'"
          class="inline-flex min-h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold transition">
          Pengumuman
          @if ($infoBaru)
            <span class="rounded-full bg-darurat px-1.5 text-[11px] font-semibold leading-5 text-white">{{ $infoBaru }}<span class="sr-only"> baru</span></span>
          @endif
        </button>
      </div>
    </x-beranda.judul>

    <div id="panel-berita" role="tabpanel" aria-labelledby="tab-berita" x-show="tab === 'berita'"
      class="grid grid-cols-10 gap-x-8 gap-y-12">
      <div class="col-span-10 lg:col-span-7">
        <livewire:berita-terkini />
      </div>
      <div class="col-span-10 lg:col-span-3">
        <x-beranda.berita-komdigi />
      </div>
    </div>

    <div id="panel-pengumuman" role="tabpanel" aria-labelledby="tab-pengumuman" x-show="tab === 'pengumuman'" x-cloak>
      <x-beranda.hari-ini :pengumuman="$pengumuman" />
    </div>
  </div>
</section>
