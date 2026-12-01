@props(['item', 'buka' => 'detail', 'malas' => true])

{{-- Modal "Detail pengumuman": gambar (poster utuh, atau gambar bawaan pengumuman), tanggal, sumber, deskripsi lengkap
     dari editor teks admin, lalu tombol buka dokumen. Taruh di dalam elemen x-data yang punya variabel `buka` (bawaan
     "detail"); tombol pembukanya cukup x-on:click="detail = true". Dipakai di beranda (tab Pengumuman di seksi Warta)
     dan halaman Pengumuman.
     `malas` (bawaan aktif): isi modal baru dibuat saat pertama dibuka (lihat <x-dialog>); matikan bila elemen yang sama
     bisa berganti pengumuman lewat morph Livewire (mis. sorotan halaman Pengumuman yang mengikuti filter). --}}
@use('App\Support\Gambar')
@use('App\Support\Tautan')
@use('App\Support\Teks')
@use('App\Support\Waktu')
@php
  $id = 'detail-pengumuman-' . $item->id;
  $judul = Teks::judul($item->judul);
  $sumber = Teks::judul($item->sumber) ?: 'Pemerintah Kota Kendari';
  $isi = $item->deskripsiHtml();
  $tautan = $item->tautanDokumen();
@endphp

{{-- Tombol tutup (anak terakhir dialog) diberi latar bulat putih agar tetap terlihat di atas gambar yang gelap. --}}
<x-dialog :buka="$buka" :malas="$malas" :judul="'judul-' . $id" lebar="max-w-2xl"
  class="!gap-0 max-h-[92dvh] overflow-y-auto !border-0 !p-0 text-slate-900 sm:!rounded-[2rem] [&>button:last-child]:right-3 [&>button:last-child]:top-3 [&>button:last-child]:bg-white/90 [&>button:last-child]:text-tinta [&>button:last-child]:opacity-100 [&>button:last-child]:shadow-md [&>button:last-child]:backdrop-blur-sm [&>button:last-child:hover]:bg-white">
  @if (Gambar::ada($item->gambar))
    {{-- Poster sering memuat teks penting: ditampilkan utuh (tidak dipotong), setinggi-tingginya 60% layar. --}}
    <img src="{{ Gambar::kecil($item->gambar, 1280) }}" alt="" width="1280" height="800" loading="lazy" decoding="async"
      class="h-auto max-h-[60dvh] w-full shrink-0 bg-krem-tua object-contain sm:rounded-t-[2rem]" />
  @else
    <img src="{{ Gambar::bawaan('pengumuman') }}" alt="" width="1600" height="1000" loading="lazy" decoding="async"
      class="aspect-[16/10] w-full shrink-0 bg-krem-tua object-cover sm:rounded-t-[2rem]" />
  @endif

  <div class="px-5 pb-6 pt-5 sm:px-8 sm:pb-8 sm:pt-7">
    <p class="pr-10 text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">Detail pengumuman</p>
    <h2 id="judul-{{ $id }}" class="mt-2 pr-8 text-balance text-xl font-semibold leading-snug text-tinta sm:text-2xl">{{ $judul }}</h2>

    <dl class="mt-4 space-y-2 text-sm sm:text-base">
      <div class="flex gap-3">
        <dt class="sr-only">Tanggal</dt>
        <x-ikon name="calendar-days" class="mt-0.5 size-5 shrink-0 text-nthmain" />
        <dd class="flex flex-wrap items-center gap-x-2 gap-y-1 font-medium text-tinta">
          <time datetime="{{ $item->tanggal->toDateString() }}">{{ $item->tanggal->copy()->locale('id')->translatedFormat('l, j F Y') }}</time>
          <span class="rounded-full bg-krem px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ Waktu::relatif($item->tanggal) }}</span>
        </dd>
      </div>
      <div class="flex gap-3">
        <dt class="sr-only">Sumber</dt>
        <x-ikon name="building-2" class="mt-0.5 size-5 shrink-0 text-nthmain" />
        <dd class="text-slate-700">{{ $sumber }}</dd>
      </div>
    </dl>

    @if ($isi !== '')
      <div class="prose prose-slate mt-5 max-w-none border-t border-black/[0.06] pt-5 prose-headings:font-semibold prose-headings:text-tinta prose-p:text-slate-700 prose-a:text-nthmain prose-a:underline-offset-4 prose-strong:text-tinta prose-li:text-slate-700 prose-li:marker:text-nthmain">
        {!! $isi !!}
      </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-2">
      @if ($tautan)
        <a href="{{ $tautan }}" target="_blank" rel="noopener"
          class="inline-flex min-h-11 items-center gap-2 rounded-full bg-main px-5 text-sm font-semibold text-white transition hover:bg-nthmain">
          <x-ikon name="file-text" class="size-4" /> Buka dokumen<span class="sr-only"> ({{ $item->jenisDokumen() }}, tab baru)</span>
        </a>
        <span class="text-xs text-slate-600">{{ Tautan::keterangan($tautan) }}</span>
      @else
        <span class="text-sm text-slate-600">Dokumen belum tersedia</span>
      @endif
    </div>
  </div>
</x-dialog>
