@props(['item', 'buka' => 'detail', 'malas' => true])

{{-- Modal "Detail agenda": sampul (foto atau gambar bawaan), tanggal, tempat, deskripsi lengkap dari editor teks admin, lalu aksi kalender
     dan peta. Taruh di dalam elemen x-data yang punya variabel `buka` (bawaan "detail"); tombol pembukanya cukup
     x-on:click="detail = true". Dipakai di beranda (seksi Agenda) dan halaman Agenda.
     `malas` (bawaan aktif): isi modal baru dibuat saat pertama dibuka (lihat <x-dialog>); matikan bila elemen yang sama
     bisa berganti agenda lewat morph Livewire (mis. sorotan halaman Agenda yang mengikuti filter). --}}
@use('App\Support\Gambar')
@use('App\Support\Teks')
@use('App\Support\Waktu')
@php
  $id = 'detail-agenda-' . $item->id;
  $nama = Teks::judul($item->nama);
  $lokasi = Teks::judul($item->lokasi);
  $isi = $item->deskripsiHtml();
  $hariIni = now(Waktu::TZ)->startOfDay();
  $mendatang = $item->tanggal->toDateString() >= $hariIni->toDateString();
  $kelasAksi = 'inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold transition';
@endphp

{{-- Tombol tutup (anak terakhir dialog) diberi latar bulat putih agar tetap terlihat di atas sampul yang gelap. --}}
<x-dialog :buka="$buka" :malas="$malas" :judul="'judul-' . $id" lebar="max-w-2xl"
  class="!gap-0 max-h-[92dvh] overflow-y-auto !border-0 !p-0 text-slate-900 sm:!rounded-[2rem] [&>button:last-child]:right-3 [&>button:last-child]:top-3 [&>button:last-child]:bg-white/90 [&>button:last-child]:text-tinta [&>button:last-child]:opacity-100 [&>button:last-child]:shadow-md [&>button:last-child]:backdrop-blur-sm [&>button:last-child:hover]:bg-white">
  {{-- Sampul selalu tampil: foto kegiatan, atau gambar bawaan agenda (sama seperti di kartu) bila belum ada. --}}
  <img src="{{ Gambar::kecil($item->gambar, 1280, 'agenda') }}" alt="" width="1280" height="800" loading="lazy" decoding="async"
    class="aspect-[16/10] w-full shrink-0 bg-krem-tua object-cover sm:rounded-t-[2rem]" />

  <div class="px-5 pb-6 pt-5 sm:px-8 sm:pb-8 sm:pt-7">
    <p class="pr-10 text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">Detail agenda</p>
    <h2 id="judul-{{ $id }}" class="mt-2 pr-8 text-balance text-xl font-semibold leading-snug text-tinta sm:text-2xl">{{ $nama }}</h2>

    <dl class="mt-4 space-y-2 text-sm sm:text-base">
      <div class="flex gap-3">
        <dt class="sr-only">Tanggal</dt>
        <x-ikon name="calendar-days" class="mt-0.5 size-5 shrink-0 text-nthmain" />
        <dd class="flex flex-wrap items-center gap-x-2 gap-y-1 font-medium text-tinta">
          <time datetime="{{ $item->tanggal->toDateString() }}">{{ $item->tanggal->copy()->locale('id')->translatedFormat('l, j F Y') }}</time>
          <span class="rounded-full bg-krem px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ Waktu::relatif($item->tanggal) }}</span>
        </dd>
      </div>
      @if ($lokasi !== '')
        <div class="flex gap-3">
          <dt class="sr-only">Tempat</dt>
          <x-ikon name="map-pin" class="mt-0.5 size-5 shrink-0 text-nthmain" />
          <dd class="text-slate-700">{{ $lokasi }}</dd>
        </div>
      @endif
    </dl>

    @if ($isi !== '')
      <div class="prose prose-slate mt-5 max-w-none border-t border-black/[0.06] pt-5 prose-headings:font-semibold prose-headings:text-tinta prose-p:text-slate-700 prose-a:text-nthmain prose-a:underline-offset-4 prose-strong:text-tinta prose-li:text-slate-700 prose-li:marker:text-nthmain">
        {!! $isi !!}
      </div>
    @endif

    <div class="mt-6 flex flex-wrap gap-2">
      @if ($mendatang)
        <a href="{{ $item->tautanKalender() }}" target="_blank" rel="noopener" class="{{ $kelasAksi }} bg-main text-white hover:bg-nthmain">
          <x-ikon name="calendar-plus" class="size-4" /> Simpan ke kalender<span class="sr-only"> (Google Calendar, tab baru)</span>
        </a>
      @endif
      @if ($lokasi !== '')
        <a href="{{ $item->tautanPeta() }}" target="_blank" rel="noopener" class="{{ $kelasAksi }} text-nthmain ring-1 ring-black/10 hover:bg-krem hover:ring-nthmain/30">
          <x-ikon name="map" class="size-4" /> Lihat lokasi<span class="sr-only"> di Google Maps (tab baru)</span>
        </a>
      @endif
    </div>
  </div>
</x-dialog>
