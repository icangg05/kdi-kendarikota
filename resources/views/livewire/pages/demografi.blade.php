{{-- Demografi Kota Kendari (menu Profil). Langkah 1: ringkasan luas kota + peta 11 kecamatan dan pil kecamatan; warga memilih
     kecamatan dulu. Langkah 2 (?kecamatan=KODE): panel luas kecamatan, peta diperbesar ke kecamatan itu berisi batas & nama
     kelurahan (kecamatan tetangga samar sebagai konteks), dan tabel luas kelurahan; menyorot baris tabel menyorot
     kelurahannya di peta dan sebaliknya. Warna peta = pewarnaan bertetangga (wilayah berbatasan tidak sewarna), bukan nilai
     data. Kelurahan tanpa batas di data peta (mis. Wundumbatu) tetap ada di tabel. Hanya luas wilayah yang ditampilkan. --}}
@use('App\Support\Demografi')
@php
  $f = fn ($n, $d = 0) => Demografi::angka($n, $d);
  // Luas wilayah selalu perkiraan: diberi ± (kecuali datanya kosong).
  $luas = fn ($n) => $n === null ? '–' : '±' . $f($n, 2);
  $r = $kota['ringkasan'];
  $kelasPil = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
@endphp

<div>
  <x-kendari-kita.kerangka judul="Demografi" aksen="Kota Kendari" :keterangan="$deskripsi" href="/profil/demografi" ringkas>
    {{-- Ringkasan kota --}}
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
      @foreach (array_filter([
        ['Luas wilayah', $luas($r['luas']), 'km²'],
        ['Kecamatan', (string) $r['kecamatan'], 'kecamatan'],
        ['Kelurahan', (string) $r['kelurahan'], 'kelurahan'],
        $r['terluas'] ? ['Kecamatan terluas', $r['terluas']['nama'], $luas($r['terluas']['luas']) . ' km²'] : null,
      ]) as [$label, $nilai, $satuan])
        <div class="rounded-3xl bg-white/70 p-5 ring-1 ring-black/5">
          <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $label }}</dt>
          <dd class="mt-3 text-3xl font-light tabular-nums tracking-tight text-tinta lg:text-4xl">{{ $nilai }}</dd>
          <dd class="mt-1 text-xs text-slate-600">{{ $satuan }}</dd>
        </div>
      @endforeach
    </dl>

    {{-- Pilih kecamatan --}}
    <section aria-labelledby="judul-pilih-kecamatan" class="mt-12 lg:mt-16">
      <h2 id="judul-pilih-kecamatan" class="text-2xl font-light tracking-tight lg:text-[2rem]">Pilih <span class="font-aksen italic text-slate-600">kecamatan</span></h2>
      <p class="mt-2 max-w-2xl text-sm text-slate-600 lg:text-base">Batas kelurahan tampil setelah Anda memilih kecamatan, lewat pil di bawah atau langsung di peta.</p>
      <nav aria-label="Kecamatan" class="-mx-4 mt-5 overflow-x-auto px-4 [scrollbar-width:none] lg:mx-0 lg:px-0 [&::-webkit-scrollbar]:hidden">
        <ul class="flex gap-2 lg:flex-wrap">
          {{-- Kembali ke ringkasan kota (peta semua kecamatan); lencana = jumlah kelurahan sekota. --}}
          <li>
            <a href="/profil/demografi" wire:click.prevent="$set('kecamatan', '')" @if (! $terpilih) aria-current="page" @endif
              @class([$kelasPil, 'bg-main text-white' => ! $terpilih, 'bg-white text-tinta ring-1 ring-black/10 hover:ring-nthmain/40' => $terpilih])>
              Semua kecamatan
              <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white/15' => ! $terpilih, 'bg-krem text-slate-600' => $terpilih])>{{ $r['kelurahan'] }}</span>
            </a>
          </li>
          @foreach ($kota['kecamatan'] as $k)
            <li>
              <a href="/profil/demografi?kecamatan={{ $k['kode'] }}" wire:click.prevent="pilih(@js($k['kode']))"
                @if ($terpilih?->kode === $k['kode']) aria-current="page" @endif
                @class([$kelasPil, 'bg-main text-white' => $terpilih?->kode === $k['kode'], 'bg-white text-tinta ring-1 ring-black/10 hover:ring-nthmain/40' => $terpilih?->kode !== $k['kode']])>
                {{ $k['nama'] }}
                <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white/15' => $terpilih?->kode === $k['kode'], 'bg-krem text-slate-600' => $terpilih?->kode !== $k['kode']])>{{ $k['kelurahan'] }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
    </section>

    <div class="mt-6" wire:loading.class="opacity-60" wire:target="pilih">
      @if (! $terpilih)
        {{-- Peta kecamatan: pilih di sini. --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
          <figure class="rounded-[2rem] bg-white p-4 ring-1 ring-black/5 sm:p-6 lg:col-span-8">
            <svg viewBox="{{ $kota['viewBox'] }}" class="h-auto w-full" role="group" aria-label="Peta kecamatan Kota Kendari, pilih untuk melihat batas kelurahan">
              @foreach ($kota['kecamatan'] as $k)
                <a href="/profil/demografi?kecamatan={{ $k['kode'] }}" wire:click.prevent="pilih(@js($k['kode']))" class="group focus:outline-none"
                  aria-label="Kecamatan {{ $k['nama'] }}, luas sekitar {{ $f($k['luas'], 2) }} km², {{ $k['kelurahan'] }} kelurahan">
                  <path d="{{ $k['d'] }}" fill="{{ Demografi::warna($k['warna']) }}" fill-rule="evenodd" stroke="#FFFFFF" stroke-width="2.5"
                    stroke-linejoin="round" class="cursor-pointer transition-opacity group-hover:opacity-75 group-focus-visible:stroke-tinta" />
                </a>
              @endforeach
              <g class="pointer-events-none select-none" aria-hidden="true" font-family="'Exo 2', sans-serif" text-anchor="middle">
                @foreach ($kota['kecamatan'] as $k)
                  @if ($k['label'])
                    <text x="{{ $k['label'][0] }}" y="{{ $k['label'][1] }}" fill="#14161B" class="text-[30px] sm:text-[21px] lg:text-[19px]"
                      font-weight="600" dominant-baseline="middle">{{ $k['nama'] }}</text>
                  @endif
                @endforeach
              </g>
            </svg>
          </figure>

          <div class="flex flex-col justify-center rounded-[2rem] bg-main p-6 text-white lg:col-span-4 lg:p-8">
            <x-ikon name="map-pinned" class="size-10 text-white/70" />
            <p class="mt-5 text-2xl font-light leading-tight">Pilih satu kecamatan <span class="font-aksen italic text-white/75">untuk mulai.</span></p>
            <p class="mt-3 text-sm leading-relaxed text-white/75">Peta lalu diperbesar ke kecamatan itu dan menampilkan batas setiap kelurahan, lengkap dengan luasnya.</p>
          </div>
        </div>
      @else
        @php
          $g = $geo['kecamatan'][$terpilih->kode] ?? null;
          [$x0, $y0, $x1, $y1] = $g['bbox'] ?? [0, 0, 1000, 1000];
          $sisi = max($x1 - $x0, $y1 - $y0);
          $pad = $sisi * 0.08;
          $vb = round($x0 - $pad, 1) . ' ' . round($y0 - $pad, 1) . ' ' . round($x1 - $x0 + 2 * $pad, 1) . ' ' . round($y1 - $y0 + 2 * $pad, 1);
          $huruf = round(($sisi + 2 * $pad) / 34, 2);
          $kelurahan = $terpilih->kelurahan->values();
          $totalLuas = $terpilih->luas_km2 ?: $kelurahan->sum('luas_km2');
          $porsiKota = $r['luas'] > 0 && $terpilih->luas_km2 ? $terpilih->luas_km2 / $r['luas'] * 100 : null;
          $tanpaBatas = $kelurahan->filter(fn ($kel) => empty($geo['kelurahan'][$kel->kode]['d'] ?? null));
        @endphp

        <div x-data="{ aktif: null }" wire:key="kecamatan-{{ $terpilih->kode }}" class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
          {{-- Panel kecamatan --}}
          <div class="relative overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:col-span-12 lg:p-8">
            <span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-white/[0.05]"></span>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
              <div>
                <h2 class="text-[1.75rem] font-light leading-tight lg:text-[2.5rem]">Kecamatan <span class="font-aksen italic text-white/80">{{ $terpilih->nama }}</span></h2>
                <p class="mt-1 text-sm text-white/70">
                  {{ $terpilih->kelurahan_count }} kelurahan{{ $terpilih->ibukota ? ' · ibu kota kecamatan ' . $terpilih->ibukota : '' }}
                </p>
              </div>
              <dl class="grid grid-cols-3 gap-3 lg:flex">
                @foreach ([
                  ['Luas wilayah', $luas($terpilih->luas_km2), 'km²'],
                  ['Porsi luas kota', $porsiKota !== null ? $f($porsiKota, 1) : '–', '%'],
                  ['Kelurahan', (string) $terpilih->kelurahan_count, 'kelurahan'],
                ] as [$label, $nilai, $satuan])
                  <div class="rounded-2xl bg-white/[0.08] px-4 py-3 lg:min-w-[9rem]">
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/65">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-light tabular-nums lg:text-2xl">{{ $nilai }}</dd>
                    <dd class="text-[11px] leading-tight text-white/60">{{ $satuan }}</dd>
                  </div>
                @endforeach
              </dl>
            </div>
          </div>

          {{-- Peta kelurahan --}}
          <figure class="rounded-[2rem] bg-white p-3 ring-1 ring-black/5 sm:p-5 lg:col-span-7">
            <svg viewBox="{{ $vb }}" class="h-auto max-h-[70vh] w-full" role="img" aria-labelledby="judul-peta-kelurahan">
              <title id="judul-peta-kelurahan">Peta batas kelurahan di Kecamatan {{ $terpilih->nama }}</title>
              {{-- Kecamatan lain: konteks samar. --}}
              @foreach ($kota['kecamatan'] as $k)
                @if ($k['kode'] !== $terpilih->kode)
                  <path d="{{ $k['d'] }}" fill="#ECE8DF" fill-rule="evenodd" stroke="#FFFFFF" stroke-width="1.5" vector-effect="non-scaling-stroke" />
                @endif
              @endforeach
              @foreach ($kelurahan as $kel)
                @php($gk = $geo['kelurahan'][$kel->kode] ?? null)
                @if (! empty($gk['d']))
                  <path d="{{ $gk['d'] }}" fill="{{ Demografi::warna($gk['warna'] ?? 0) }}" fill-rule="evenodd" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"
                    vector-effect="non-scaling-stroke" class="cursor-pointer transition-[fill]"
                    :style="aktif === @js($kel->kode) ? 'fill: {{ Demografi::SOROT }}' : ''"
                    x-on:mouseenter="aktif = @js($kel->kode)" x-on:mouseleave="aktif = null">
                    <title>{{ $kel->nama }}: {{ $luas($kel->luas_km2) }} km²</title>
                  </path>
                @endif
              @endforeach
              {{-- Garis luar kecamatan terpilih. --}}
              @if ($g)
                <path d="{{ $g['d'] }}" fill="none" stroke="#173454" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" class="pointer-events-none" />
              @endif
              <g class="pointer-events-none select-none" aria-hidden="true" font-family="'Exo 2', sans-serif" text-anchor="middle" font-weight="600">
                @foreach ($kelurahan as $kel)
                  @php($gk = $geo['kelurahan'][$kel->kode] ?? null)
                  @if (! empty($gk['d']))
                    @php($lebarKel = $gk['bbox'][2] - $gk['bbox'][0])
                    @php($ukuran = min($huruf, max($huruf * 0.55, $lebarKel / max(1, mb_strlen($kel->nama)) / 0.62)))
                    <text x="{{ $gk['label'][0] }}" y="{{ $gk['label'][1] }}" font-size="{{ round($ukuran, 2) }}" dominant-baseline="middle"
                      fill="#14161B" stroke="#FFFFFF" stroke-width="{{ round($ukuran / 4, 2) }}" stroke-linejoin="round" paint-order="stroke"
                      :fill="aktif === @js($kel->kode) ? '#FFFFFF' : '#14161B'" :stroke="aktif === @js($kel->kode) ? '{{ Demografi::SOROT }}' : '#FFFFFF'">{{ $kel->nama }}</text>
                  @endif
                @endforeach
              </g>
            </svg>
            @if ($tanpaBatas->isNotEmpty())
              <figcaption class="mt-3 flex items-start gap-2 rounded-2xl bg-krem px-4 py-3 text-xs text-slate-600">
                <x-ikon name="info" class="mt-px size-4 shrink-0 text-nthmain" />
                Batas Kelurahan {{ $tanpaBatas->pluck('nama')->join(', ', ' dan ') }} belum tersedia di data peta; luasnya tetap tercantum di tabel.
              </figcaption>
            @endif
          </figure>

          {{-- Tabel kelurahan --}}
          <div class="rounded-[2rem] bg-white p-5 ring-1 ring-black/5 lg:col-span-5 lg:p-6">
            <h3 class="font-semibold text-tinta">Kelurahan di Kecamatan {{ $terpilih->nama }}</h3>
            <div class="-mx-1.5 mt-3 overflow-x-auto sm:-mx-2">
              <table class="w-full text-[13px] sm:text-sm">
                <thead>
                  <tr class="text-left text-[10px] font-semibold uppercase tracking-[0.1em] text-slate-500 sm:text-[11px] sm:tracking-[0.12em]">
                    <th scope="col" class="px-1.5 pb-2 font-semibold sm:px-2">Kelurahan</th>
                    <th scope="col" class="px-1.5 pb-2 text-right font-semibold sm:px-2">Luas km²</th>
                    <th scope="col" class="px-1.5 pb-2 text-right font-semibold sm:px-2">Porsi luas</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-black/[0.06]">
                  @foreach ($kelurahan as $kel)
                    @php($porsi = $totalLuas && $kel->luas_km2 ? $kel->luas_km2 / $totalLuas * 100 : null)
                    <tr x-on:mouseenter="aktif = @js($kel->kode)" x-on:mouseleave="aktif = null" :class="aktif === @js($kel->kode) ? 'bg-krem' : ''" class="transition-colors">
                      <th scope="row" class="px-1.5 py-2.5 text-left font-medium text-tinta sm:px-2">
                        {{ $kel->nama }}
                        @if (empty($geo['kelurahan'][$kel->kode]['d'] ?? null))
                          <span class="ml-1 text-xs font-normal text-slate-500">(belum di peta)</span>
                        @endif
                      </th>
                      <td class="px-1.5 py-2.5 text-right tabular-nums sm:px-2">{{ $luas($kel->luas_km2) }}</td>
                      <td class="px-1.5 py-2.5 text-right sm:px-2">
                        <span class="inline-flex items-center justify-end gap-2">
                          <span class="hidden h-1.5 w-16 overflow-hidden rounded-full bg-krem sm:block" aria-hidden="true">
                            <span class="block h-full rounded-full bg-nthmain" style="width: {{ round($porsi ?? 0, 1) }}%"></span>
                          </span>
                          <span class="tabular-nums text-slate-600">{{ $porsi !== null ? $f($porsi, 1) . '%' : '–' }}</span>
                        </span>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
                <tfoot>
                  <tr class="border-t border-black/10 font-semibold text-tinta">
                    <th scope="row" class="px-1.5 pt-2.5 text-left sm:px-2">Jumlah</th>
                    <td class="px-1.5 pt-2.5 text-right tabular-nums sm:px-2">{{ $luas($kelurahan->sum('luas_km2')) }}</td>
                    <td class="px-1.5 pt-2.5 text-right tabular-nums sm:px-2">100%</td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
      @endif
    </div>

    <p class="mt-8 text-xs leading-relaxed text-slate-500">
      @if ($kota['sumber'])Luas wilayah, sumber: {{ $kota['sumber'] }}. @endif
      {{ $geo['sumber'] }}.
    </p>
  </x-kendari-kita.kerangka>
</div>
