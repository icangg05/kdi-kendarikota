@props(['item', 'hariIni', 'mendatang' => false])

@php
  $nama = \App\Support\Teks::judul($item->nama);
  $lokasi = \App\Support\Teks::judul($item->lokasi);
  $keterangan = \App\Support\Teks::kalimat($item->deskripsiTeks());
  $tanggal = $item->tanggal->copy()->locale('id');
  $selisih = (int) \Illuminate\Support\Carbon::parse($hariIni->toDateString())->diffInDays($item->tanggal->toDateString(), false);
  $relatif = ! $mendatang ? null : match (true) {
    $selisih <= 0 => 'Hari ini',
    $selisih === 1 => 'Besok',
    $selisih <= 30 => $selisih . ' hari lagi',
    default => null,
  };
  $adaFoto = \App\Support\Gambar::ada($item->gambar);
  $kelasAksi = 'inline-flex min-h-10 items-center gap-1.5 rounded-full px-4 text-sm font-semibold text-nthmain ring-1 ring-black/10 transition hover:bg-krem hover:ring-nthmain/30';
@endphp

{{-- Baris linimasa agenda: ubin tanggal, nama, tempat, kutipan keterangan (3 baris), foto kegiatan atau gambar default
     agenda bila belum ada (keduanya bisa diperbesar). Tombol "Selengkapnya" membuka modal berisi deskripsi lengkap
     (<x-agenda.detail>). Agenda mendatang: label "Besok"/"N hari lagi" dan aksi bergaris (simpan ke kalender, lihat
     lokasi); tombol berisi warna hanya di sorotan. --}}
<li x-data="{ detail: false }" {{ $attributes->class(["flex items-start gap-4 p-4 sm:gap-5 sm:p-6"]) }}>
  <x-event.ubin-tanggal :tanggal="$item->tanggal" bawah="hari" />

  <div class="min-w-0 flex-1 sm:flex sm:gap-6">
    <div class="min-w-0 flex-1">
      <h4 class="text-balance font-semibold leading-snug text-tinta lg:text-lg">{{ $nama }}</h4>
      <p class="sr-only"><time datetime="{{ $item->tanggal->toDateString() }}">{{ $tanggal->translatedFormat('l, j F Y') }}</time></p>
      @if ($relatif || $lokasi !== '')
        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm">
          @if ($relatif)
            <span class="rounded-full bg-main px-2.5 py-0.5 text-xs font-semibold text-white">{{ $relatif }}</span>
          @endif
          @if ($lokasi !== '')
            <span class="flex min-w-0 gap-1.5 text-slate-700"><x-ikon name="map-pin" class="mt-0.5 size-4 shrink-0 text-slate-500" /><span>{{ $lokasi }}</span></span>
          @endif
        </div>
      @endif

      @if ($keterangan !== '')
        <p class="mt-2.5 line-clamp-3 max-w-prose text-sm leading-relaxed text-slate-600">{{ $keterangan }}</p>
      @endif

      <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" x-on:click="detail = true" aria-haspopup="dialog" class="{{ $kelasAksi }}">
          <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $nama }}</span>
        </button>
        @if ($mendatang)
          <a href="{{ $item->tautanKalender() }}" target="_blank" rel="noopener" class="{{ $kelasAksi }}">
            <x-ikon name="calendar-plus" class="size-4" /> Simpan ke kalender<span class="sr-only"> {{ $nama }} (Google Calendar, tab baru)</span>
          </a>
          @if ($lokasi !== '')
            <a href="{{ $item->tautanPeta() }}" target="_blank" rel="noopener" class="{{ $kelasAksi }}">
              <x-ikon name="map" class="size-4" /> Lihat lokasi<span class="sr-only"> {{ $lokasi }} di Google Maps (tab baru)</span>
            </a>
          @endif
        @endif
      </div>
      <x-agenda.detail :item="$item" />
    </div>

    {{-- Ponsel: gambar kecil di bawah keterangan; mulai sm di kanan. --}}
    @if ($adaFoto)
      <a href="{{ asset('storage/' . $item->gambar) }}" data-fancybox="agenda" data-caption="{{ $nama }}" aria-label="Perbesar foto {{ $nama }}"
        class="group mt-3 block w-32 shrink-0 cursor-zoom-in overflow-hidden rounded-2xl bg-krem-tua sm:mt-0 sm:w-44 lg:w-52">
        <img src="{{ \App\Support\Gambar::kecil($item->gambar, 480) }}" alt="" width="480" height="300" loading="lazy" decoding="async"
          class="aspect-[16/10] w-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03]" />
      </a>
    @else
      <a href="{{ \App\Support\Gambar::bawaan('agenda') }}" data-fancybox="agenda" data-type="image" data-caption="{{ $nama }}" aria-label="Perbesar gambar {{ $nama }}"
        class="group mt-3 block w-32 shrink-0 cursor-zoom-in overflow-hidden rounded-2xl bg-krem-tua sm:mt-0 sm:w-44 lg:w-52">
        <img src="{{ \App\Support\Gambar::bawaan('agenda') }}" alt="" width="480" height="300" loading="lazy" decoding="async"
          class="aspect-[16/10] w-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03]" />
      </a>
    @endif
  </div>
</li>
