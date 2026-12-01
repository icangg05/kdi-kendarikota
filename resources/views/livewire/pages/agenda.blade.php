@use('App\Support\Gambar')
@use('App\Support\Teks')

@php
  $tab = ['mendatang' => ['Mendatang', 'calendar-clock'], 'terlaksana' => ['Terlaksana', 'history']];
  $lainnya = $waktuAktif === 'mendatang' ? 'terlaksana' : 'mendatang';
  $saring = $kata !== '' || $tahunAktif;
  // Tiga tingkat kendali dibedakan: pil halaman (navy, di kerangka), tab waktu (segmen putih di atas jalur krem),
  // chip saringan (bergaris; aktif berona biru muda dengan tanda centang).
  $kelasChip = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $chipAktif = 'bg-nthmain/10 text-main ring-1 ring-inset ring-nthmain/50';
  $chipPasif = 'text-slate-700 ring-1 ring-inset ring-black/10 hover:bg-white';
  $kelasTombol = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';

  if ($sorotan) {
    $namaSorotan = Teks::judul($sorotan->nama);
    $lokasiSorotan = Teks::judul($sorotan->lokasi);
    $selisih = (int) \Illuminate\Support\Carbon::parse($hariIni->toDateString())->diffInDays($sorotan->tanggal->toDateString(), false);
    $relatifSorotan = match (true) { $selisih <= 0 => 'Hari ini', $selisih === 1 => 'Besok', default => $selisih . ' hari lagi' };
  }
@endphp

{{-- Agenda bergaya halaman event dalam dunia beranda (hero ringkas): tab Mendatang/Terlaksana, pencarian, saringan
     tahun; agenda terdekat disorot besar (foto, atau gambar default agenda), lalu linimasa per bulan. Tanpa agenda mendatang,
     tab Terlaksana dibuka dengan baris status tanggal agenda terakhir. --}}
<div>
  <x-kendari-kita.kerangka judul="Agenda" aksen="Kota Kendari" :keterangan="$deskripsi" href="/event/agenda" :menu="config('menu.event.menu')"
    :remah="[['Event', null], ['Agenda', null]]" label-nav="Halaman event" :tetangga="false" ringkas>
    <div x-data="galeri({ Hash: false })">
      <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
        <div role="group" aria-label="Waktu agenda" class="grid grid-cols-2 gap-1 rounded-full bg-krem-tua p-1 sm:inline-grid sm:w-max">
          @foreach ($tab as $kunci => [$label, $ikon])
            <button type="button" wire:click="$set('waktu', '{{ $kunci }}')" aria-pressed="{{ $waktuAktif === $kunci ? 'true' : 'false' }}"
              @class([
                'inline-flex min-h-10 items-center justify-center gap-2 whitespace-nowrap rounded-full px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain sm:px-5',
                'bg-white text-tinta shadow-[0_4px_12px_-6px_rgb(20_22_27/0.35)] ring-1 ring-black/5' => $waktuAktif === $kunci,
                'text-slate-700 hover:text-tinta' => $waktuAktif !== $kunci,
              ])>
              <x-ikon :name="$ikon" class="size-4 max-sm:hidden" /> {{ $label }}
              <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-krem text-tinta' => $waktuAktif === $kunci, 'bg-white/60 text-slate-600' => $waktuAktif !== $kunci])>{{ $jumlah[$kunci] }}<span class="sr-only"> agenda</span></span>
            </button>
          @endforeach
        </div>

        <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-sm">
          <label for="cari-agenda" class="sr-only">Cari agenda</label>
          <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
          <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
          <input id="cari-agenda" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
            placeholder="Cari kegiatan atau tempat"
            class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
        </form>
      </div>

      {{-- Saringan tahun (Terlaksana): satu baris yang bisa digeser. Ringkasan hasil tampil saat menyaring; selain itu
           jumlah sudah ada di tab, jadi baris ini cukup untuk pembaca layar. --}}
      <div class="mb-6 flex flex-col gap-2 lg:mb-8 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
        @if ($daftarTahun->count() > 1)
          <div x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
            role="group" aria-label="Tahun agenda" class="relative flex min-w-0 gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <button type="button" wire:click="$set('tahun', '')" aria-pressed="{{ $tahunAktif ? 'false' : 'true' }}"
              @class([$kelasChip, $chipAktif => ! $tahunAktif, $chipPasif => $tahunAktif])>
              @if (! $tahunAktif) <x-ikon name="check" class="size-4" /> @endif Semua tahun
            </button>
            @foreach ($daftarTahun as $tahun => $n)
              <button type="button" wire:click="$set('tahun', '{{ $tahun }}')" aria-pressed="{{ $tahunAktif === (int) $tahun ? 'true' : 'false' }}"
                @class([$kelasChip, 'tabular-nums', $chipAktif => $tahunAktif === (int) $tahun, $chipPasif => $tahunAktif !== (int) $tahun])>
                @if ($tahunAktif === (int) $tahun) <x-ikon name="check" class="size-4" /> @endif
                {{ $tahun }} <span class="text-xs text-slate-600">{{ $n }}<span class="sr-only"> agenda</span></span>
              </button>
            @endforeach
          </div>
        @endif
        <p aria-live="polite" @class(['shrink-0 text-sm text-slate-600', 'sr-only' => ! $saring || ! $agenda->total()])>
          @if ($agenda->total())
            <span class="tabular-nums">{{ $agenda->total() }}</span> agenda {{ $waktuAktif }}{{ $tahunAktif ? ' tahun ' . $tahunAktif : '' }}{{ $kata !== '' ? ' cocok dengan “' . $kata . '”' : '' }}.
          @else
            Tidak ada agenda {{ $waktuAktif }}{{ $kata !== '' ? ' yang cocok dengan “' . $kata . '”' : '' }}.
          @endif
        </p>
      </div>

      @if ($waktuAktif === 'terlaksana' && $terakhir && $kata === '' && $agenda->onFirstPage())
        <p class="mb-8 flex items-start gap-3 rounded-2xl bg-white px-4 py-3.5 text-sm leading-relaxed text-slate-700 ring-1 ring-black/5 lg:mb-10 lg:items-center lg:px-5">
          <x-ikon name="calendar-clock" class="mt-0.5 size-5 shrink-0 text-nthmain lg:mt-0" />
          <span><span class="font-semibold text-tinta">Belum ada agenda mendatang.</span> Agenda terakhir tercatat
            <time datetime="{{ $terakhir->toDateString() }}" class="whitespace-nowrap">{{ $terakhir->locale('id')->translatedFormat('l, j F Y') }}</time>.</span>
        </p>
      @endif

      @if ($sorotan)
        {{-- Agenda terdekat: satu-satunya tempat gambar besar dan tombol berisi warna. --}}
        <section aria-labelledby="judul-agenda-terdekat" class="mb-12 lg:mb-16">
          <h2 id="judul-agenda-terdekat" class="mb-5 text-2xl font-light tracking-tight lg:text-[2rem]">Agenda <span class="font-aksen italic text-slate-600">terdekat</span></h2>
          <article x-data="{ detail: false }" class="grid overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5 lg:grid-cols-12">
            <div class="relative bg-krem-tua lg:col-span-7">
              @if (Gambar::ada($sorotan->gambar))
                <a href="{{ asset('storage/' . $sorotan->gambar) }}" data-fancybox="agenda" data-caption="{{ $namaSorotan }}" aria-label="Perbesar foto {{ $namaSorotan }}"
                  class="group block h-full cursor-zoom-in overflow-hidden">
                  <img src="{{ Gambar::kecil($sorotan->gambar, 1280) }}" srcset="{{ Gambar::kecil($sorotan->gambar, 720) }} 720w, {{ Gambar::kecil($sorotan->gambar, 1280) }} 1280w"
                    sizes="(min-width: 1024px) 58vw, 100vw" alt="" width="1280" height="800" decoding="async"
                    class="aspect-[16/10] size-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03] lg:aspect-auto lg:min-h-[24rem]" />
                </a>
              @else
                <a href="{{ Gambar::bawaan('agenda') }}" data-fancybox="agenda" data-type="image" data-caption="{{ $namaSorotan }}" aria-label="Perbesar gambar {{ $namaSorotan }}"
                  class="group block h-full cursor-zoom-in overflow-hidden">
                  <img src="{{ Gambar::bawaan('agenda') }}" alt="" width="1600" height="1000" decoding="async"
                    class="aspect-[16/10] size-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03] lg:aspect-auto lg:min-h-[24rem]" />
                </a>
              @endif
            </div>
            <div class="flex flex-col p-6 lg:col-span-5 lg:p-10">
              <h3 class="text-balance text-2xl font-semibold leading-tight text-tinta lg:text-[2rem]">{{ $namaSorotan }}</h3>
              <dl class="mt-5 space-y-2.5 text-sm lg:text-base">
                <div class="flex gap-3">
                  <dt class="sr-only">Tanggal</dt>
                  <x-ikon name="calendar-days" class="mt-0.5 size-5 shrink-0 text-nthmain" />
                  <dd class="flex flex-wrap items-center gap-x-2 gap-y-1 font-medium text-tinta">
                    <time datetime="{{ $sorotan->tanggal->toDateString() }}">{{ $sorotan->tanggal->copy()->locale('id')->translatedFormat('l, j F Y') }}</time>
                    <span class="rounded-full bg-main px-2.5 py-0.5 text-xs font-semibold text-white">{{ $relatifSorotan }}</span>
                  </dd>
                </div>
                @if ($lokasiSorotan !== '')
                  <div class="flex gap-3">
                    <dt class="sr-only">Tempat</dt>
                    <x-ikon name="map-pin" class="mt-0.5 size-5 shrink-0 text-nthmain" />
                    <dd class="text-slate-700">{{ $lokasiSorotan }}</dd>
                  </div>
                @endif
              </dl>
              @if (Teks::kalimat($sorotan->deskripsiTeks()) !== '')
                <p class="mt-5 line-clamp-4 max-w-prose text-sm leading-relaxed text-slate-600 lg:text-base">{{ Teks::kalimat($sorotan->deskripsiTeks()) }}</p>
              @endif
              <div class="mt-auto flex flex-wrap gap-2 pt-6">
                <a href="{{ $sorotan->tautanKalender() }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                  <x-ikon name="calendar-plus" class="size-4" /> Simpan ke kalender<span class="sr-only"> (Google Calendar, tab baru)</span>
                </a>
                @if ($lokasiSorotan !== '')
                  <a href="{{ $sorotan->tautanPeta() }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem hover:ring-nthmain/30">
                    <x-ikon name="map" class="size-4" /> Lihat lokasi<span class="sr-only"> di Google Maps (tab baru)</span>
                  </a>
                @endif
                <button type="button" x-on:click="detail = true" aria-haspopup="dialog" class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem hover:ring-nthmain/30">
                  <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $namaSorotan }}</span>
                </button>
              </div>
              {{-- Sorotan berganti mengikuti filter (morph Livewire pada elemen yang sama): isi modal tidak dibuat malas. --}}
              <x-agenda.detail :item="$sorotan" :malas="false" />
            </div>
          </article>
        </section>
      @endif

      <section aria-labelledby="judul-daftar-agenda">
        <h2 id="judul-daftar-agenda" tabindex="-1" data-fokus-paginasi
          @class(['mb-6 text-2xl font-light tracking-tight focus:outline-none lg:text-[2rem]' => $sorotan && $kelompok->isNotEmpty(), 'sr-only' => ! ($sorotan && $kelompok->isNotEmpty())])>
          @if ($sorotan)
            Agenda <span class="font-aksen italic text-slate-600">berikutnya</span>
          @else
            Daftar agenda {{ $waktuAktif }}
          @endif
        </h2>

        <div wire:loading.class="opacity-60" wire:target="cari, waktu, tahun, gotoPage, nextPage, previousPage" class="transition-opacity">
          @foreach ($kelompok as $bulan => $daftar)
            @php($awalBulan = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $bulan . '-01')->locale('id'))
            <div wire:key="bulan-{{ $bulan }}" @class(['mt-8 lg:mt-10' => ! $loop->first])>
              <h3 class="mb-3 flex items-center gap-3 text-base font-semibold text-tinta lg:text-lg">
                <span class="shrink-0">{{ $awalBulan->translatedFormat('F') }} <span class="font-normal text-slate-600">{{ $awalBulan->format('Y') }}</span></span>
                <span aria-hidden="true" class="h-px flex-1 bg-black/10"></span>
              </h3>
              <ol class="divide-y divide-black/[0.06] overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5">
                @foreach ($daftar as $item)
                  <x-agenda.baris :item="$item" :hari-ini="$hariIni" :mendatang="$waktuAktif === 'mendatang'" wire:key="agenda-{{ $item->id }}" />
                @endforeach
              </ol>
            </div>
          @endforeach

          @if ($agenda->isEmpty())
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
              <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain">
                <x-ikon :name="$kata !== '' ? 'search' : $tab[$waktuAktif][1]" class="size-6" />
              </span>
              @if ($kata !== '')
                <p class="mt-4 text-balance text-lg font-semibold">Tidak ada agenda {{ $waktuAktif }} yang cocok dengan “{{ $kata }}”</p>
                @if ($jumlah[$lainnya] > 0)
                  <p class="mt-1 text-slate-600">Ada {{ $jumlah[$lainnya] }} hasil di agenda {{ $lainnya }}.</p>
                  <button type="button" wire:click="$set('waktu', '{{ $lainnya }}')" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                    Lihat hasil di {{ $tab[$lainnya][0] }}
                  </button>
                @else
                  <p class="mt-1 text-slate-600">Coba kata lain, misalnya nama kegiatan, gedung, atau kecamatan.</p>
                  <button type="button" wire:click="$set('cari', '')" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Hapus pencarian</button>
                @endif
              @elseif ($waktuAktif === 'mendatang')
                <p class="mt-4 text-lg font-semibold">Belum ada agenda yang dijadwalkan</p>
                <p class="mt-1 text-slate-600">Jadwal kegiatan berikutnya diumumkan di halaman ini.</p>
                @if ($jumlah['terlaksana'] > 0)
                  <button type="button" wire:click="$set('waktu', 'terlaksana')" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                    Lihat {{ $jumlah['terlaksana'] }} agenda terlaksana
                  </button>
                @endif
              @else
                <p class="mt-4 text-lg font-semibold">Belum ada agenda yang tercatat</p>
              @endif
            </div>
          @endif
        </div>

        <div class="mt-10 lg:mt-12">{{ $agenda->links('pagination.pil', ['satuan' => 'agenda']) }}</div>
      </section>
    </div>
  </x-kendari-kita.kerangka>
</div>
