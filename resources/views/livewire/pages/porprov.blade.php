@php
  // `$medali` adalah saringan peraih medali (properti Livewire); palet medali bernama $paletMedali.
  $paletMedali = \App\Support\Porprov::MEDALI;
  $adaJadwal = $semua->isNotEmpty();
  $kelasChip = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $chipAktif = 'bg-nthmain/10 text-main ring-1 ring-inset ring-nthmain/50';
  $chipPasif = 'text-slate-700 ring-1 ring-inset ring-black/10 hover:bg-white';
  $kelasTombol = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $ikonHasil = ['menang' => ['check', 'text-emerald-700'], 'kalah' => ['x', 'text-slate-500'], 'imbang' => ['minus', 'text-slate-500']];
  $labelHari = $daftarHari->firstWhere('tanggal', $hariAktif)['panjang'] ?? null;
@endphp

{{-- Porprov XV Sultra 2026 dalam dunia beranda (kerangka ringkas, halaman tersendiri tanpa pil Agenda/Pengumuman/Video,
     lihat config/menu.php): perolehan medali (kartu navy Kota
     Kendari + klasemen kab/kota, komponen yang sama dengan beranda; sebelum acara: hitung mundur), lalu jadwal & hasil
     kontingen Kendari per hari dengan saringan cabor, kata kunci, dan peraih medali (tersimpan di URL), lalu daftar
     venue tiap cabang olahraga. --}}
<div>
  <x-kendari-kita.kerangka judul="Porprov XV" aksen="Sultra 2026" :keterangan="'Kontingen Kota Kendari di Pekan Olahraga Provinsi Sulawesi Tenggara, ' . $ringkasan['jadwalEvent'] . '.'"
    href="/porprov2026" :menu="[]" :remah="[['Porprov XV 2026', null]]" :tetangga="false" ringkas>
    {{-- Logo acara: kanan hero di desktop; di ponsel/tablet hero bertinggi tetap, jadi kartunya di awal isi. --}}
    <x-slot:samping>
      <x-porprov.logo muat="eager" class="w-72 shadow-[0_24px_60px_-28px_rgb(0_0_0/0.7)] xl:w-80" />
    </x-slot:samping>
    <x-porprov.logo class="mb-8 w-60 sm:w-64 lg:hidden" />

    <section id="klasemen" aria-labelledby="judul-perolehan" class="scroll-mt-28 lg:scroll-mt-32">
      <h2 id="judul-perolehan" class="mb-5 text-2xl font-light tracking-tight lg:text-[2rem]">Perolehan <span class="font-aksen italic text-slate-600">medali</span></h2>
      {{-- grid-cols-1 + min-w-0: tabel lebar (bergulir sendiri) tidak boleh melebarkan halaman di ponsel. --}}
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
        <div @class(['lg:col-span-4' => $ringkasan['sudahDimulai'], 'lg:col-span-5' => ! $ringkasan['sudahDimulai']])>
          <x-porprov.kartu-tuan-rumah :data="$ringkasan" :fase="$fase" status :tautan="$adaJadwal ? ['#jadwal', 'Jadwal & hasil pertandingan'] : null" />
        </div>

        @if ($ringkasan['sudahDimulai'] && $ringkasan['tampilKontingenLain'])
          <div class="min-w-0 lg:col-span-8">
            <x-porprov.kartu-klasemen :data="$ringkasan" />
          </div>
        @elseif ($ringkasan['sudahDimulai'])
          {{-- Kab/kota lain disembunyikan admin: pengganti klasemen = medali Kota Kendari per cabor. --}}
          @if ($ringkasan['caborKendari']->isNotEmpty())
            <div class="min-w-0 lg:relative lg:col-span-8">
              <x-porprov.cabor-kendari :cabor-kendari="$ringkasan['caborKendari']" :medali="$paletMedali" :status="$ringkasan['statusLabel']" />
            </div>
          @endif
        @else
          <div class="lg:col-span-7">
            <div class="h-full rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:p-8">
              <h3 class="text-lg font-semibold text-tinta">Yang perlu diketahui</h3>
              <dl class="mt-4 divide-y divide-black/[0.06] text-sm">
                @foreach ([
                  ['calendar-days', 'Waktu', $ringkasan['jadwalEvent']],
                  ['trophy', 'Peserta', $ringkasan['jumlahKontingen'] . ' kabupaten/kota se-Sulawesi Tenggara'],
                  ['chart-column', 'Klasemen', 'Tampil di halaman ini begitu medali pertama dibagikan, urut emas lalu perak lalu perunggu'],
                  ['clock', 'Jadwal Kendari', $adaJadwal ? 'Sudah tersedia di bawah, waktu dalam WITA' : 'Diumumkan panitia menjelang pembukaan, tampil di bawah'],
                ] as [$ikon, $label, $isi])
                  <div class="flex gap-3 py-3 first:pt-0 last:pb-0">
                    <x-ikon :name="$ikon" class="mt-0.5 size-5 shrink-0 text-nthmain" />
                    <div class="sm:flex sm:gap-3">
                      <dt class="font-semibold text-tinta sm:w-32 sm:shrink-0">{{ $label }}</dt>
                      <dd class="text-slate-700">{{ $isi }}</dd>
                    </div>
                  </div>
                @endforeach
              </dl>
            </div>
          </div>
        @endif
      </div>
    </section>

    <section id="jadwal" aria-labelledby="judul-jadwal" class="mt-12 scroll-mt-28 lg:mt-16 lg:scroll-mt-32">
      <div class="mb-5 flex flex-col gap-1 lg:flex-row lg:items-end lg:justify-between lg:gap-6">
        <h2 id="judul-jadwal" tabindex="-1" class="text-2xl font-light tracking-tight focus:outline-none lg:text-[2rem]">Jadwal &amp; <span class="font-aksen italic text-slate-600">hasil</span></h2>
        <p class="text-sm text-slate-600">Pertandingan kontingen Kota Kendari · waktu WITA</p>
      </div>

      @if (! $adaJadwal)
        <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
          <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="calendar-clock" class="size-6" /></span>
          <p class="mt-4 text-lg font-semibold">Jadwal pertandingan belum diumumkan</p>
          <p class="mx-auto mt-1 max-w-md text-slate-600">Jadwal kontingen Kota Kendari tampil di sini begitu dirilis panitia, menjelang pembukaan {{ $ringkasan['jadwalEvent'] }}.</p>
        </div>
      @else
        {{-- Chip hari: satu baris yang bisa digeser; angka = pertandingan yang cocok dengan saringan lain. --}}
        <div x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
          role="group" aria-label="Hari pertandingan" class="relative mb-3 flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          <button type="button" wire:click="$set('hari', 'semua')" aria-pressed="{{ $hariAktif === 'semua' ? 'true' : 'false' }}"
            @class([$kelasChip, $chipAktif => $hariAktif === 'semua', $chipPasif => $hariAktif !== 'semua'])>
            @if ($hariAktif === 'semua') <x-ikon name="check" class="size-4" /> @endif
            Semua hari <span class="text-xs tabular-nums text-slate-600">{{ $cocok->count() }}<span class="sr-only"> pertandingan</span></span>
          </button>
          @foreach ($daftarHari as $h)
            <button type="button" wire:key="hari-{{ $h['tanggal'] }}" wire:click="$set('hari', '{{ $h['tanggal'] }}')" aria-pressed="{{ $hariAktif === $h['tanggal'] ? 'true' : 'false' }}"
              @class([$kelasChip, $chipAktif => $hariAktif === $h['tanggal'], $chipPasif => $hariAktif !== $h['tanggal'], 'opacity-60' => $h['jumlah'] === 0 && $hariAktif !== $h['tanggal']])>
              @if ($hariAktif === $h['tanggal']) <x-ikon name="check" class="size-4" /> @endif
              {{ $h['label'] }} <span class="text-xs tabular-nums text-slate-600">{{ $h['jumlah'] }}<span class="sr-only"> pertandingan</span></span>
            </button>
          @endforeach
        </div>

        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <form role="search" x-on:submit.prevent class="relative w-full sm:flex-1 lg:max-w-sm">
            <label for="cari-jadwal" class="sr-only">Cari atlet, cabor, atau venue</label>
            <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
            <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
            <input id="cari-jadwal" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
              placeholder="Cari atlet, cabor, atau venue"
              class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
          </form>
          <div class="flex gap-2">
            <div class="relative min-w-0 flex-1 sm:w-56 sm:flex-none">
              <label for="cabor-jadwal" class="sr-only">Cabang olahraga</label>
              <select id="cabor-jadwal" wire:model.live="cabor"
                class="h-12 w-full appearance-none truncate rounded-full border-0 bg-white pl-4 pr-10 text-base text-tinta ring-1 ring-black/10 focus:ring-2 focus:ring-nthmain">
                <option value="">Semua cabor</option>
                @foreach ($daftarCabor as $c)
                  <option value="{{ $c }}">{{ $c }}</option>
                @endforeach
              </select>
              <x-ikon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
            </div>
            <button type="button" wire:click="$toggle('medali')" aria-pressed="{{ $medali ? 'true' : 'false' }}"
              @class([$kelasChip, 'min-h-12', $chipAktif => $medali, $chipPasif => ! $medali])>
              <x-ikon :name="$medali ? 'check' : 'medal'" class="size-4" /> Peraih medali
            </button>
          </div>
        </div>

        {{-- Ringkasan (diumumkan ke pembaca layar) dan jalan pintas menghapus saringan. --}}
        <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 lg:mb-8">
          <p aria-live="polite" class="text-sm text-slate-600">
            <span class="font-semibold tabular-nums text-tinta">{{ $grup->sum(fn ($g) => $g['items']->count()) }}</span> pertandingan{{ $hariAktif !== 'semua' ? ' · ' . $labelHari : '' }}{{ $caborAktif ? ' · ' . $caborAktif : '' }}{{ $medali ? ' · peraih medali' : '' }}{{ $kata !== '' ? ' · “' . $kata . '”' : '' }}
            @unless ($tersaring || $hariAktif !== 'semua')
              <span class="text-slate-600">({{ $semua->where('selesai', true)->count() }} selesai, {{ $semua->where('selesai', false)->count() }} mendatang)</span>
            @endunless
          </p>
          @if ($tersaring)
            <button type="button" wire:click="hapusSaringan" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
              <x-ikon name="x" class="size-4" /> Hapus saringan
            </button>
          @endif
        </div>

        <div wire:loading.class="opacity-60" wire:target="hari, cabor, cari, medali, hapusSaringan" class="transition-opacity">
          @forelse ($grup as $g)
            <div wire:key="grup-{{ $g['tanggal'] }}" @class(['mt-8 lg:mt-10' => ! $loop->first])>
              {{-- Judul hari menempel di bawah navbar selama daftarnya digulir. --}}
              <div class="sticky top-[4.75rem] z-[5] -mx-2 mb-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 rounded-2xl bg-krem/95 px-2 py-2 backdrop-blur-sm lg:top-[5.75rem]">
                <h3 class="flex items-center gap-2 text-base font-semibold text-tinta lg:text-lg">
                  {{ $g['label'] }}
                  @if ($g['hariIni'])
                    <span class="rounded-full bg-main px-2.5 py-0.5 text-xs font-semibold text-white">Hari ini</span>
                  @endif
                </h3>
                @if ($g['medali']->isNotEmpty())
                  <p class="flex items-center gap-2 text-sm font-semibold tabular-nums text-tinta">
                    <span class="sr-only">Medali Kendari hari itu:</span>
                    @foreach ($g['medali'] as $kunci => $n)
                      <span class="inline-flex items-center gap-1">
                        <span class="size-3 rounded-full bg-gradient-to-b {{ $paletMedali[$kunci]['gradien'] }} ring-1 ring-black/10" aria-hidden="true"></span>
                        {{ $n }}<span class="sr-only"> {{ mb_strtolower($paletMedali[$kunci]['label']) }}{{ $loop->last ? '' : ',' }}</span>
                      </span>
                    @endforeach
                  </p>
                @endif
              </div>

              {{-- Tabel ringkas (permintaan Kabid Kominfo, Des 2026). Desktop (md+): kolom Jam | Cabor & nomor | Atlet / tim | Venue |
                   Hasil. Ponsel: baris yang sama disusun ulang dengan grid (jam di kiri; cabor, atlet, venue, hasil bertumpuk
                   di kanan lewat col-start-2) dan judul kolom hanya untuk pembaca layar; sel yang kosong disembunyikan.
                   Venue yang belum diisi di admin sudah diganti venue cabornya dari daftar panitia (App\Livewire\Pages\Porprov). --}}
              <div class="overflow-hidden rounded-3xl bg-white ring-1 ring-black/10">
                <table class="w-full border-collapse text-left text-sm">
                  <caption class="sr-only">Jadwal dan hasil pertandingan Kota Kendari, {{ $g['label'] }}</caption>
                  <thead class="max-md:sr-only">
                    <tr class="border-b border-tinta/15 bg-krem/60 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-600">
                      <th scope="col" class="w-20 py-2.5 pl-6 pr-3">Jam</th>
                      <th scope="col" class="w-[26%] py-2.5 pr-4">Cabor &amp; nomor</th>
                      <th scope="col" class="py-2.5 pr-4">Atlet / tim</th>
                      <th scope="col" class="w-[20%] py-2.5 pr-4">Venue</th>
                      <th scope="col" class="w-[22%] py-2.5 pr-6">Hasil</th>
                    </tr>
                  </thead>
                  {{-- Garis antarbaris sengaja tegas (permintaan Des 2026) supaya tiap pertandingan jelas batasnya. --}}
                  <tbody class="divide-y divide-tinta/15">
                    @foreach ($g['items'] as $j)
                      <tr wire:key="jadwal-{{ $j['id'] }}" class="grid grid-cols-[3rem_minmax(0,1fr)] gap-x-3 gap-y-0.5 px-4 py-3 transition-colors hover:bg-krem/50 md:table-row md:p-0">
                        @if ($j['waktu'])
                          <td class="row-span-4 pt-px font-semibold tabular-nums text-main md:table-cell md:py-3 md:pl-6 md:pr-3 md:align-top">{{ $j['waktu'] }}</td>
                        @else
                          {{-- Jam belum ditetapkan panitia: "Menyesuaikan". Di ponsel kolom jam (3rem) terlalu sempit, jadi
                               tampil sebagai baris pertama rincian. --}}
                          <td class="col-start-2 text-xs font-semibold text-slate-500 md:table-cell md:whitespace-nowrap md:py-3 md:pl-6 md:pr-3 md:align-top md:leading-5">
                            <span class="inline-flex items-center gap-1 md:hidden"><x-ikon name="clock" class="size-3.5" /> Jam menyesuaikan</span><span class="max-md:hidden">Menyesuaikan</span>
                          </td>
                        @endif
                        <td class="col-start-2 leading-snug text-nthmain md:table-cell md:py-3 md:pr-4 md:align-top">
                          <span class="font-semibold">{{ $j['cabor'] }}</span>@if ($j['nomor'])<span class="text-slate-600"> · {{ $j['nomor'] }}</span>@endif
                        </td>
                        <td class="col-start-2 text-balance font-semibold leading-snug text-tinta md:table-cell md:py-3 md:pr-4 md:align-top">
                          {{ $j['peserta'] }}@if ($j['lawan']) <span class="font-normal text-slate-600">vs {{ $j['lawan'] }}</span>@endif
                        </td>
                        <td @class(['col-start-2 md:table-cell md:py-3 md:pr-4 md:align-top', 'max-md:hidden' => ! $j['venue']])>
                          @if ($j['venue'])
                            <a href="{{ $j['peta'] }}" target="_blank" rel="noopener" class="inline-flex items-start gap-1.5 text-slate-600 underline-offset-4 hover:text-nthmain hover:underline md:text-[13px] md:leading-snug">
                              <x-ikon name="map-pin" class="mt-0.5 size-3.5 shrink-0" /> <span>{{ $j['venue'] }}<span class="sr-only"> (Google Maps, tab baru)</span></span>
                            </a>
                          @else
                            {{-- Venue tidak diisi dan cabornya tidak ada di daftar venue panitia. --}}
                            <span class="text-xs font-semibold leading-5 text-slate-500">Menyesuaikan</span>
                          @endif
                        </td>
                        <td @class(['col-start-2 max-md:mt-1 md:table-cell md:py-3 md:pr-6 md:align-top', 'max-md:hidden' => ! $j['selesai'] && ! $j['menunggu']])>
                          @if ($j['selesai'])
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                              <span class="inline-flex items-center gap-1 font-semibold text-tinta">
                                @isset($ikonHasil[$j['kelompok']])
                                  <x-ikon :name="$ikonHasil[$j['kelompok']][0]" class="size-4 shrink-0 {{ $ikonHasil[$j['kelompok']][1] }}" />
                                @endisset
                                {{ $j['hasil'] }}
                              </span>
                              @if ($j['medali'] && isset($paletMedali[$j['medali']]))
                                <span class="inline-flex items-center gap-1 rounded-full bg-gradient-to-b px-2 py-0.5 text-xs font-semibold ring-1 ring-black/5 {{ $paletMedali[$j['medali']]['gradien'] }} {{ $paletMedali[$j['medali']]['teks'] }}">
                                  <x-ikon name="medal" class="size-3.5" /> {{ $paletMedali[$j['medali']]['label'] }}
                                </span>
                              @endif
                            </span>
                          @elseif ($j['menunggu'])
                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">Menunggu hasil</span>
                          @else
                            <span class="text-slate-400">–<span class="sr-only">belum bertanding</span></span>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @empty
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
              <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="search" class="size-6" /></span>
              <p class="mt-4 text-balance text-lg font-semibold">Tidak ada pertandingan yang cocok</p>
              @if ($hariAktif !== 'semua' && $cocok->isNotEmpty())
                <p class="mt-1 text-slate-600">Ada {{ $cocok->count() }} pertandingan yang cocok di hari lain.</p>
                <button type="button" wire:click="$set('hari', 'semua')" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Tampilkan semua hari</button>
              @else
                <p class="mt-1 text-slate-600">Coba nama atlet lain, cabang olahraga, atau nama venue.</p>
                <button type="button" wire:click="hapusSaringan" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Hapus saringan</button>
              @endif
            </div>
          @endforelse
        </div>
      @endif
    </section>

    {{-- Venue tiap cabang olahraga (App\Support\Porprov::VENUE, daftar panitia), urut abjad, sebagai tabel berjudul kolom
         Cabor | Venue dengan garis antarbaris yang tegas. Layar lebar: dibelah dua tabel berdampingan (paruh pertama di
         kiri) supaya tidak terlalu panjang; di ponsel keduanya bersambung, judul kolom tabel kedua hanya untuk pembaca layar. --}}
    <section id="venue" aria-labelledby="judul-venue" class="mt-12 scroll-mt-28 lg:mt-16 lg:scroll-mt-32">
      <div class="mb-5 flex flex-col gap-1 lg:flex-row lg:items-end lg:justify-between lg:gap-6">
        <h2 id="judul-venue" class="text-2xl font-light tracking-tight lg:text-[2rem]">Venue <span class="font-aksen italic text-slate-600">pertandingan</span></h2>
        <p class="text-sm text-slate-600">{{ count($venue) }} cabang olahraga · urut abjad</p>
      </div>
      <div class="rounded-[2rem] bg-white px-5 py-4 ring-1 ring-black/5 sm:px-6 lg:grid lg:grid-cols-2 lg:gap-x-10 lg:px-8 lg:py-6">
        @foreach (array_chunk($venue, (int) ceil(count($venue) / 2)) as $bagian)
          <table @class(['w-full table-fixed text-left text-sm', 'max-lg:border-t max-lg:border-black/10' => ! $loop->first])>
            @if ($loop->first)
              <caption class="sr-only">Venue pertandingan tiap cabang olahraga Porprov XV Sulawesi Tenggara 2026</caption>
            @endif
            {{-- Lebar kolom dikunci di sini: judul kolom tabel kedua tersembunyi di ponsel, jadi tidak bisa jadi patokan. --}}
            <colgroup><col class="w-2/5"><col></colgroup>
            <thead @class(['max-lg:sr-only' => ! $loop->first])>
              <tr class="border-b-2 border-tinta/15 text-xs font-semibold uppercase tracking-[0.12em] text-slate-600">
                <th scope="col" class="pb-3 pr-4">Cabor</th>
                <th scope="col" class="pb-3">Venue</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-black/10">
              @foreach ($bagian as [$namaCabor, $tempat])
                <tr class="align-top">
                  <th scope="row" class="py-3 pr-4 font-semibold text-tinta">{{ $namaCabor }}</th>
                  <td class="py-3 text-slate-700">{{ $tempat }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @endforeach
      </div>
      <p class="mt-3 text-xs text-slate-600">Sumber: daftar venue pertandingan panitia Porprov XV Sulawesi Tenggara 2026.</p>
    </section>
  </x-kendari-kita.kerangka>
</div>
