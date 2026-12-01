@props(['id' => 'pemutar-video'])

{{-- Modal pemutar video (beranda & halaman Video Kegiatan), tata letak seperti halaman tonton YouTube: pemutar, judul,
     tanggal unggah, lalu kotak deskripsi yang terlipat tiga baris dengan tombol "Selengkapnya". Diisi oleh <x-video.kartu>
     lewat variabel Alpine induk: `putar` (ID YouTube), `judul`, `tanggal`, `deskripsi`. Iframe baru dibuat saat dibuka
     (x-if) dan dibuang saat ditutup, jadi suara ikut berhenti. --}}
<x-dialog buka="putar" malas :judul="'judul-' . $id" lebar="max-w-4xl" class="!gap-0 max-h-[92dvh] overflow-y-auto !border-0 !p-0 text-slate-900">
  <div class="flex items-center justify-between gap-3 border-b px-5 py-3 pr-12">
    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">Video kegiatan</p>
    <a :href="'https://www.youtube.com/watch?v=' + putar" target="_blank" rel="noopener"
      class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap text-xs font-semibold text-nthmain hover:underline">
      <x-ikon name="youtube" class="size-3.5" /> Buka di YouTube<span class="sr-only"> (tab baru)</span>
    </a>
  </div>
  <div class="aspect-video w-full bg-black">
    <template x-if="putar">
      <iframe class="size-full" :src="'https://www.youtube-nocookie.com/embed/' + putar + '?autoplay=1&rel=0'"
        :title="judul" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
    </template>
  </div>
  <div class="px-5 pb-6 pt-4 sm:px-6" x-data="{ lengkap: false }" x-effect="putar; lengkap = false">
    <h2 id="judul-{{ $id }}" class="text-pretty text-lg font-semibold leading-snug text-tinta sm:text-xl" x-text="judul"></h2>
    <div class="mt-3 rounded-2xl bg-krem p-4 text-sm leading-relaxed text-slate-700">
      <p class="font-semibold text-tinta" x-show="tanggal" x-text="tanggal"></p>
      <template x-if="deskripsi">
        <div>
          <p class="mt-1 whitespace-pre-line break-words" :class="lengkap ? '' : 'line-clamp-3'" x-text="deskripsi"></p>
          <button type="button" x-show="deskripsi.length > 220 || deskripsi.split('\n').length > 3" x-on:click="lengkap = ! lengkap" :aria-expanded="lengkap"
            class="mt-2 inline-flex min-h-9 items-center font-semibold text-tinta hover:underline"
            x-text="lengkap ? 'Tampilkan lebih sedikit' : 'Selengkapnya'"></button>
        </div>
      </template>
      <p class="mt-1 text-slate-500" x-show="! deskripsi">Video ini belum berdeskripsi.</p>
    </div>
  </div>
</x-dialog>
