@props(['agenda'])

{{-- "Agenda Kota Kendari" (gaya remake). Gagasan dari seksi event portal kota lain (sorotan besar + daftar di sampingnya),
     diterjemahkan ke dunia beranda: sorotan berupa panel navy membulat dengan tanggal raksasa serif miring sebagai grafis
     (atau foto agenda bertirai gelap bila ada), hitung mundur dalam hari (agenda hanya bertanggal, tanpa jam), dan daftar
     agenda lain di kartu putih dengan ubin tanggal (atau foto kecil) serta lencana status. Data dari Beranda.php: agenda
     terdekat mulai hari ini, ditambah agenda terakhir bila kurang. Tanpa agenda sama sekali, seksi tidak tampil.
     "Selengkapnya" di sorotan dan judul di daftar membuka modal deskripsi lengkap (<x-agenda.detail>). --}}
@use('App\Support\Gambar')
@use('App\Support\Teks')
@use('App\Support\Waktu')
@php
  $hariIni = now(Waktu::TZ)->startOfDay();
  $sorotan = $agenda->first();
  $lainnya = $agenda->slice(1)->values();

  $status = function ($item) use ($hariIni) {
    $selisih = (int) $hariIni->diffInDays(\Illuminate\Support\Carbon::parse($item->tanggal->toDateString(), Waktu::TZ), false);

    return match (true) {
      $selisih === 0 => ['label' => 'Hari ini', 'kelas' => 'bg-emerald-100 text-emerald-800', 'selisih' => 0],
      $selisih > 0 => ['label' => 'Mendatang', 'kelas' => 'bg-nthmain/10 text-nthmain', 'selisih' => $selisih],
      default => ['label' => 'Terlaksana', 'kelas' => 'bg-slate-100 text-slate-600', 'selisih' => $selisih],
    };
  };
@endphp

@if ($sorotan)
  @php
    $s = $status($sorotan);
    $nama = Teks::judul($sorotan->nama);
    $lokasi = Teks::judul($sorotan->lokasi);
    $deskripsi = Teks::kalimat($sorotan->deskripsiTeks());
    $bergambar = Gambar::ada($sorotan->gambar);
    $t = $sorotan->tanggal->copy()->locale('id');
  @endphp

  <section id="agenda" aria-labelledby="judul-agenda" class="scroll-mt-24 pb-16 lg:pb-24">
    <div class="container">
      <x-beranda.judul id="judul-agenda" judul="Agenda" aksen="Kota Kendari"
        keterangan="Kegiatan Pemerintah Kota Kendari. Simpan tanggalnya ke kalender atau buka lokasinya di peta.">
        <a href="/event/agenda" wire:navigate class="mt-2 inline-flex min-h-10 items-center gap-1 font-semibold text-nthmain hover:underline">
          Semua agenda <x-ikon name="arrow-right" class="size-4" />
        </a>
      </x-beranda.judul>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
        {{-- Sorotan --}}
        <article x-data="{ detail: false }" aria-labelledby="judul-agenda-sorotan" @class([
          'relative isolate flex min-h-[26rem] flex-col overflow-hidden rounded-[2rem] p-6 text-white sm:p-8 lg:min-h-[31rem] lg:p-10',
          'lg:col-span-7' => $lainnya->isNotEmpty(), 'lg:col-span-12' => $lainnya->isEmpty(),
          'bg-tinta' => $bergambar, 'bg-main' => ! $bergambar,
        ])>
          @if ($bergambar)
            <img src="{{ Gambar::kecil($sorotan->gambar, 1280) }}" alt="" loading="lazy" decoding="async"
              class="absolute inset-0 -z-10 size-full object-cover" />
            <span aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-t from-tinta via-tinta/75 to-tinta/20"></span>
          @else
            {{-- Tanggal raksasa sebagai grafis (dekoratif; tanggalnya ditulis lengkap di bawah). --}}
            <span aria-hidden="true" class="pointer-events-none absolute -right-4 -top-10 -z-10 select-none font-aksen text-[15rem] italic leading-none text-white/[0.07] sm:text-[19rem] lg:-right-2 lg:-top-14 lg:text-[24rem]">{{ $t->format('j') }}</span>
            <span aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-16 -z-10 size-72 rounded-full bg-white/[0.05]"></span>
          @endif

          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-main">
              {{ $s['selisih'] >= 0 ? 'Agenda terdekat' : 'Agenda terakhir' }}
            </span>
            <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white/90 backdrop-blur">{{ Waktu::relatif($sorotan->tanggal) }}</span>
          </div>

          <div class="mt-auto pt-16">
            <p class="flex items-center gap-2 text-sm font-medium text-white/80 lg:text-base">
              <x-ikon name="calendar-days" class="size-5 shrink-0" />
              <time datetime="{{ $sorotan->tanggal->toDateString() }}">{{ $t->translatedFormat('l, j F Y') }}</time>
            </p>
            <h3 id="judul-agenda-sorotan" class="mt-3 max-w-2xl text-balance text-[1.75rem] font-semibold leading-tight lg:text-[2.5rem]">{{ $nama }}</h3>
            @if ($lokasi !== '')
              <p class="mt-3 flex items-start gap-2 text-sm text-white/80 lg:text-base">
                <x-ikon name="map-pin" class="mt-0.5 size-5 shrink-0" /> {{ $lokasi }}
              </p>
            @endif
            @if ($deskripsi !== '')
              <p class="mt-4 line-clamp-2 max-w-xl text-sm leading-relaxed text-white/70 lg:text-[15px]">{{ $deskripsi }}</p>
            @endif

            <div class="mt-7 flex flex-wrap items-end gap-x-6 gap-y-4">
              @if ($s['selisih'] > 0)
                <div>
                  <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/60">Dimulai dalam</p>
                  <p class="mt-1.5 flex items-baseline gap-2">
                    <span class="rounded-2xl bg-white/10 px-4 py-2 text-4xl font-light tabular-nums ring-1 ring-white/15 backdrop-blur">{{ $s['selisih'] }}</span>
                    <span class="text-sm font-semibold text-white/85">hari</span>
                  </p>
                </div>
              @elseif ($s['selisih'] === 0)
                <p class="inline-flex items-center gap-2 rounded-full bg-emerald-400/15 px-4 py-2 text-sm font-semibold text-emerald-200 ring-1 ring-emerald-300/30">
                  <span class="size-2 rounded-full bg-emerald-400" aria-hidden="true"></span> Berlangsung hari ini
                </p>
              @endif

              <div class="flex flex-wrap gap-2">
                @if ($s['selisih'] >= 0)
                  <a href="{{ $sorotan->tautanKalender() }}" target="_blank" rel="noopener"
                    class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-main transition hover:bg-krem focus-visible:outline-white">
                    <x-ikon name="calendar-plus" class="size-4" /> Simpan ke kalender<span class="sr-only"> (Google Calendar, tab baru)</span>
                  </a>
                @endif
                @if ($lokasi !== '')
                  <a href="{{ $sorotan->tautanPeta() }}" target="_blank" rel="noopener"
                    class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white/10 px-5 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/20 focus-visible:outline-white">
                    <x-ikon name="map" class="size-4" /> Lihat lokasi<span class="sr-only"> di Google Maps (tab baru)</span>
                  </a>
                @endif
                <button type="button" x-on:click="detail = true" aria-haspopup="dialog"
                  class="inline-flex min-h-11 items-center gap-2 rounded-full px-3 text-sm font-semibold text-white/85 transition hover:text-white hover:underline focus-visible:outline-white">
                  <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $nama }}</span>
                </button>
              </div>
            </div>
          </div>
          <x-agenda.detail :item="$sorotan" />
        </article>

        {{-- Agenda lainnya --}}
        @if ($lainnya->isNotEmpty())
          <div class="flex flex-col rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:col-span-5 lg:p-7">
            <h3 class="text-lg font-semibold text-tinta">Agenda lainnya</h3>
            <p class="mt-0.5 text-sm text-slate-600">Kegiatan sebelum dan sesudahnya.</p>

            <ul class="mt-4 divide-y divide-black/[0.06]">
              @foreach ($lainnya as $item)
                @php($si = $status($item))
                <li x-data="{ detail: false }" class="flex gap-4 py-4 first:pt-2">
                  @if (Gambar::ada($item->gambar))
                    <img src="{{ Gambar::kecil($item->gambar, 160) }}" alt="" loading="lazy" class="size-14 shrink-0 rounded-2xl object-cover sm:size-16" />
                  @else
                    <x-event.ubin-tanggal :tanggal="$item->tanggal" bawah="tahun" />
                  @endif
                  <div class="min-w-0">
                    {{-- Judul membuka modal detail agenda. --}}
                    <button type="button" x-on:click="detail = true" aria-haspopup="dialog"
                      class="line-clamp-2 text-left font-semibold leading-snug text-tinta underline-offset-4 hover:text-nthmain hover:underline">{{ Teks::judul($item->nama) }}</button>
                    <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600">
                      <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $si['kelas'] }}">{{ $si['label'] }}</span>
                      <time datetime="{{ $item->tanggal->toDateString() }}" class="sr-only">{{ Waktu::lengkap($item->tanggal) }}</time>
                      @if (Teks::judul($item->lokasi) !== '')
                        <span class="min-w-0 truncate">{{ Teks::judul($item->lokasi) }}</span>
                      @endif
                    </p>
                  </div>
                  <x-agenda.detail :item="$item" />
                </li>
              @endforeach
            </ul>

            <a href="/event/agenda" wire:navigate
              class="mt-auto inline-flex min-h-11 items-center justify-center gap-1.5 border-t border-black/[0.06] pt-4 text-sm font-semibold text-nthmain hover:underline">
              Lihat agenda lainnya <x-ikon name="arrow-right" class="size-4" />
            </a>
          </div>
        @endif
      </div>
    </div>
  </section>
@endif
