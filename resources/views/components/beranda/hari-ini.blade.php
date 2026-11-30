@props(['pengumuman'])

{{-- Isi tab "Pengumuman" di seksi Warta (data dari Beranda.php): pengumuman dengan tanggal terbaru, berjajar tiga di
     desktop. Judul membuka dokumen; kutipan deskripsi dan tombol "Selengkapnya" membuka modal detail
     (<x-pengumuman.detail>). Tanggal ditampilkan relatif ("1 tahun yang lalu"); tanggal lengkapnya di title & untuk
     pembaca layar. Agenda tampil di seksinya sendiri (components/beranda/agenda). --}}
@use('App\Support\Teks')
@use('App\Support\Waktu')

<div class="flex flex-col rounded-3xl bg-white p-5 ring-1 ring-black/5 lg:p-7">
  <h3 class="flex items-center gap-3 text-lg font-semibold text-tinta">
    <span class="flex size-10 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="megaphone" class="size-5" /></span>
    Pengumuman terbaru
  </h3>

  @if ($pengumuman->isNotEmpty())
    <ul class="mt-4 grid divide-y divide-black/5 lg:grid-cols-3 lg:gap-6 lg:divide-y-0">
      @foreach ($pengumuman as $item)
        @php($ringkas = Teks::kalimat($item->deskripsiTeks()))
        <li x-data="{ detail: false }" class="py-3.5 lg:border-l lg:border-black/5 lg:py-1 lg:pl-6 lg:first:border-l-0 lg:first:pl-0">
          <a href="{{ $item->tautanDokumen() ?? $item->link }}" target="_blank" rel="noopener" class="group block">
            <span class="font-medium leading-snug text-tinta group-hover:underline">{{ $item->judul }}</span>
            <x-ikon name="external-link" class="ml-1 inline size-3.5 align-[-2px] text-slate-400" />
            <span class="sr-only">(tab baru)</span>
          </a>
          <p class="mt-1 text-sm text-slate-600">
            <time datetime="{{ $item->tanggal->toDateString() }}" title="{{ Waktu::lengkap($item->tanggal, false) }}">{{ Waktu::relatif($item->tanggal) }}<span class="sr-only">, {{ Waktu::lengkap($item->tanggal, false) }}</span></time>
            @if ($item->sumber) · {{ $item->sumber }} @endif
          </p>
          @if ($ringkas !== '')
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ $ringkas }}</p>
          @endif
          <button type="button" x-on:click="detail = true" aria-haspopup="dialog"
            class="mt-1 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-nthmain hover:underline">
            <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $item->judul }}</span>
          </button>
          <x-pengumuman.detail :item="$item" />
        </li>
      @endforeach
    </ul>
  @else
    <p class="mt-4 text-sm text-slate-600">Belum ada pengumuman yang tercatat.</p>
  @endif

  <a href="/event/pengumuman" wire:navigate
    class="mt-auto inline-flex min-h-10 items-center gap-1 self-start pt-4 text-sm font-semibold text-nthmain hover:underline">
    Semua pengumuman <x-ikon name="arrow-right" class="size-4" />
  </a>
</div>
