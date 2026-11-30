@props(['data'])

{{-- "Demografi Kota Kendari" (gaya remake): peta SVG 11 kecamatan (App\Support\Demografi; batas dari
     resources/data/peta-kendari.json, luas dari /admin/demografi). Warna peta = pewarnaan bertetangga (bukan nilai data):
     kecamatan yang berbatasan tidak pernah sewarna. Arahkan kursor / fokus keyboard ke kecamatan di peta atau di daftar:
     panel navy berganti ke luas kecamatan itu; klik membuka /profil/demografi?kecamatan=KODE (batas kelurahan). Layar sentuh
     tidak punya hover: ketuk pertama memilih kecamatan (panel berganti), ketuk kedua pada kecamatan yang sama membuka
     halamannya. Karena itu tautan kecamatan tidak memakai wire:navigate (ia berpindah saat mousedown, sebelum click bisa
     dicegah), melainkan buka() → Livewire.navigate(). Tanpa JavaScript panel tetap menampilkan angka kota dan semua
     kecamatan tetap tertaut. --}}
@use('App\Support\Demografi')
@if ($data && count($data['kecamatan']))
  @php
    $f = fn ($n, $d = 0) => Demografi::angka($n, $d);
    // Luas wilayah selalu perkiraan: diberi ± (kecuali datanya kosong).
    $luas = fn ($n) => $n === null ? '–' : '±' . $f($n, 2);
    $r = $data['ringkasan'];
    $maks = max(array_map(fn ($k) => $k['luas'] ?? 0, $data['kecamatan'])) ?: 1;
    $urutLuas = collect($data['kecamatan'])->sortByDesc('luas')->values();
    // Angka siap tampil untuk panel (diformat di server, dibaca Alpine saat kursor/fokus berpindah).
    $panel = collect($data['kecamatan'])->mapWithKeys(fn ($k) => [$k['kode'] => [
      'judul' => 'Kecamatan ' . $k['nama'],
      'sub' => $k['ibukota'] ? 'Ibu kota kecamatan ' . $k['ibukota'] : '',
      'a' => ['Luas wilayah', $luas($k['luas']), 'km²'],
      'b' => ['Porsi luas kota', $k['porsi'] !== null ? $f($k['porsi'], 1) : '–', '%'],
      'c' => ['Kelurahan', (string) $k['kelurahan'], 'kelurahan'],
    ]])->all();
    $kota = ['judul' => 'Kota Kendari', 'sub' => 'Pilih kecamatan di peta atau daftar',
      'a' => ['Luas wilayah', $luas($r['luas']), 'km²'],
      'b' => ['Kecamatan', (string) $r['kecamatan'], 'kecamatan'],
      'c' => ['Kelurahan', (string) $r['kelurahan'], 'kelurahan']];
  @endphp

  <section id="demografi" aria-labelledby="judul-demografi" class="scroll-mt-24 pb-16 lg:pb-24"
    x-on:pointerdown="sentuh = $event.pointerType !== 'mouse'"
    x-data="{
      aktif: null, sentuh: false, panel: @js($panel), kota: @js($kota),
      get p() { return this.aktif ? this.panel[this.aktif] : this.kota },
      buka(e, kode) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return
        e.preventDefault()
        if (this.sentuh && this.aktif !== kode) { this.aktif = kode; return }
        Livewire.navigate(e.currentTarget.getAttribute('href'))
      },
    }">
    <div class="container">
      <x-beranda.judul id="judul-demografi" judul="Demografi" aksen="Kota Kendari"
        :keterangan="'Luas wilayah ' . $luas($r['luas']) . ' km² terbagi dalam ' . $r['kecamatan'] . ' kecamatan dan ' . $r['kelurahan'] . ' kelurahan. Arahkan atau ketuk kecamatan untuk melihat luas dan batas kelurahannya.'">
        <a href="/profil/demografi" wire:navigate class="mt-2 inline-flex min-h-10 items-center gap-1 font-semibold text-nthmain hover:underline">
          Detail per kelurahan <x-ikon name="arrow-right" class="size-4" />
        </a>
      </x-beranda.judul>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
        {{-- Peta --}}
        <figure class="flex flex-col rounded-[2rem] bg-white p-4 ring-1 ring-black/5 sm:p-6 lg:col-span-7">
          <div class="flex flex-1 items-center">
            <svg viewBox="{{ $data['viewBox'] }}" class="h-auto w-full" role="group" aria-label="Peta kecamatan Kota Kendari">
              @foreach ($data['kecamatan'] as $k)
                <a href="/profil/demografi?kecamatan={{ $k['kode'] }}" class="focus:outline-none" x-on:click="buka($event, @js($k['kode']))"
                  aria-label="Kecamatan {{ $k['nama'] }}: luas sekitar {{ $f($k['luas'], 2) }} km², {{ $k['kelurahan'] }} kelurahan. Lihat batas kelurahan."
                  x-on:pointerenter="$event.pointerType === 'mouse' && (aktif = @js($k['kode']))" x-on:pointerleave="$event.pointerType === 'mouse' && (aktif = null)"
                  x-on:focus="$el.matches(':focus-visible') && (aktif = @js($k['kode']))" x-on:blur="aktif = null">
                  <path d="{{ $k['d'] }}" fill="{{ Demografi::warna($k['warna']) }}" fill-rule="evenodd" stroke="#FFFFFF" stroke-width="2.5" stroke-linejoin="round"
                    class="cursor-pointer transition-[fill,opacity] duration-200"
                    :style="aktif === @js($k['kode']) ? 'fill: {{ Demografi::SOROT }}' : ''"
                    :class="aktif && aktif !== @js($k['kode']) ? 'opacity-60' : ''" />
                </a>
              @endforeach
              {{-- Label di lapisan atas, tidak menangkap kursor; putih di atas kecamatan yang disorot. --}}
              <g class="pointer-events-none select-none" aria-hidden="true" font-family="'Exo 2', sans-serif" text-anchor="middle">
                @foreach ($data['kecamatan'] as $k)
                  @if ($k['label'])
                    <text x="{{ $k['label'][0] }}" y="{{ $k['label'][1] }}" fill="#14161B" :fill="aktif === @js($k['kode']) ? '#FFFFFF' : '#14161B'"
                      class="text-[30px] sm:text-[21px] lg:text-[19px]" font-weight="600" dominant-baseline="middle">{{ $k['nama'] }}</text>
                  @endif
                @endforeach
              </g>
            </svg>
          </div>

          @if ($data['sumber'])
            <figcaption class="mt-4 border-t border-black/[0.06] pt-4 text-xs text-slate-600">Luas wilayah, sumber: {{ $data['sumber'] }}.</figcaption>
          @endif
        </figure>

        <div class="flex flex-col gap-4 lg:col-span-5 lg:gap-5">
          {{-- Panel angka: kota, atau kecamatan yang sedang disorot. --}}
          <div class="relative overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:p-7" aria-live="polite">
            <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-white/[0.06]"></span>
            <div class="relative">
              <p class="text-2xl font-semibold leading-tight" x-text="p.judul">{{ $kota['judul'] }}</p>
              <p class="mt-1 text-sm text-white/70" x-text="p.sub">{{ $kota['sub'] }}</p>

              <dl class="mt-6 grid grid-cols-2 gap-3">
                @foreach (['a', 'b', 'c'] as $kunci)
                  <div @class(['rounded-2xl bg-white/[0.07] p-3.5', 'col-span-2' => $kunci === 'a'])>
                    <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/65" x-text="p.{{ $kunci }}[0]">{{ $kota[$kunci][0] }}</dt>
                    <dd class="mt-1.5 text-2xl font-light tabular-nums lg:text-[1.75rem]"><span x-text="p.{{ $kunci }}[1]">{{ $kota[$kunci][1] }}</span>
                      <span class="text-sm text-white/70" x-text="p.{{ $kunci }}[2]">{{ $kota[$kunci][2] }}</span></dd>
                  </div>
                @endforeach
              </dl>

              {{-- Baris bawah: "Terluas" saat tak ada kecamatan disorot, petunjuk membuka halaman saat ada. Ketiganya ditumpuk
                   di sel grid yang sama dan hanya visibilitasnya yang berganti, jadi tinggi panel tetap dan peta tidak bergeser. --}}
              <div class="mt-4 grid text-sm text-white/75">
                @if ($r['terluas'])
                  <p class="col-start-1 row-start-1" :class="{ invisible: aktif }">
                    Terluas: <b class="font-semibold text-white">Kecamatan {{ $r['terluas']['nama'] }}</b> ({{ $luas($r['terluas']['luas']) }} km²)
                  </p>
                @endif
                <p class="invisible col-start-1 row-start-1" :class="{ invisible: ! aktif || sentuh }">
                  Klik untuk melihat batas kelurahannya <x-ikon name="arrow-right" class="inline size-4 align-[-0.2em]" />
                </p>
                <p class="invisible col-start-1 row-start-1" :class="{ invisible: ! aktif || ! sentuh }">
                  Ketuk sekali lagi untuk melihat batas kelurahannya <x-ikon name="arrow-right" class="inline size-4 align-[-0.2em]" />
                </p>
              </div>
            </div>
          </div>

          {{-- Luas per kecamatan (juga alternatif peta untuk pembaca layar). --}}
          <div class="rounded-[2rem] bg-white p-5 ring-1 ring-black/5 lg:p-6">
            <h3 class="font-semibold text-tinta">Luas per kecamatan <span class="font-normal text-slate-500">(km²)</span></h3>
            <ol class="mt-3 space-y-0.5">
              @foreach ($urutLuas as $k)
                <li>
                  <a href="/profil/demografi?kecamatan={{ $k['kode'] }}" x-on:click="buka($event, @js($k['kode']))"
                    x-on:pointerenter="$event.pointerType === 'mouse' && (aktif = @js($k['kode']))" x-on:pointerleave="$event.pointerType === 'mouse' && (aktif = null)"
                    x-on:focus="$el.matches(':focus-visible') && (aktif = @js($k['kode']))" x-on:blur="aktif = null"
                    :class="aktif === @js($k['kode']) ? 'bg-krem' : ''"
                    class="group grid grid-cols-[7rem_1fr_auto] items-center gap-3 rounded-xl px-2 py-1.5 text-sm transition hover:bg-krem focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                    <span class="truncate font-medium text-tinta">{{ $k['nama'] }}</span>
                    <span class="h-2 overflow-hidden rounded-full bg-krem" aria-hidden="true">
                      <span class="block h-full rounded-full bg-nthmain/70" style="width: {{ round(($k['luas'] ?? 0) / $maks * 100, 1) }}%"></span>
                    </span>
                    <span class="tabular-nums text-slate-700">{{ $luas($k['luas']) }}</span>
                  </a>
                </li>
              @endforeach
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>
@endif
