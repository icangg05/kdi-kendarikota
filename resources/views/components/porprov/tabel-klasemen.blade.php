@props(['klasemen', 'ringkas' => 0, 'medali', 'total', 'caborKendari' => collect(), 'status' => 'Klasemen Sementara'])

@php
  // Total terbesar = lebar penuh bar komposisi; bar lain sebanding (gagasan bar medali dari referensi klasemen Jabar).
  $maks = max(1, (int) $klasemen->max('total'));
  // Lambang kab/kota: public/img/porprov/kontingen/{slug}.webp (dari Wikimedia Commons, 128 px).
  // Monogram (huruf awal nama tanpa "Kota"/"Kab.") hanya cadangan bila berkas lambang slug itu belum ada.
  $lambang = fn (string $slug): ?string => is_file(public_path("img/porprov/kontingen/{$slug}.webp"))
    ? asset("img/porprov/kontingen/{$slug}.webp")
    : null;
  $monogram = function (string $nama): string {
    $kata = preg_split('/[\s\-]+/', trim(preg_replace('/^(Kota|Kab\.?|Kabupaten)\s+/i', '', $nama)));
    return mb_strtoupper(count($kata) > 1 ? mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1) : mb_substr($kata[0], 0, 2));
  };
  // Baris Kota Kendari bisa diklik bila sudah ada medali per cabor (App\Support\Porprov::caborKendari).
  $dirinci = $caborKendari->isNotEmpty();
  // Ikon hasil pertandingan di jendela per cabor (sama dengan tabel jadwal /porprov2026).
  $ikonHasil = ['menang' => ['check', 'text-emerald-700'], 'kalah' => ['x', 'text-slate-500'], 'imbang' => ['minus', 'text-slate-500']];
@endphp

{{-- Klasemen perolehan medali semua kab/kota (seksi beranda, induknya components/porprov/perolehan-medali).
     Tiga besar berlencana emas/perak/perunggu, baris Kota Kendari disorot, bar komposisi medali per kontingen, baris total.
     Alpine dari induk: `semua` (tampilkan semua baris), `kataKunci` (pencarian nama), `adaHasil`, dan untuk jendela
     per cabor `rinci` + `lihatRinci()`.
     ringkas = N: tanpa pencarian, hanya N teratas + Kota Kendari yang tampil sampai `semua` bernilai true.
     Khusus Kota Kendari (permintaan Kabid Kominfo, Des 2026): klik barisnya membuka jendela rincian medali per cabor
     (<dialog> bawaan: Esc, fokus, dan latar redup dari browser; klik latar juga menutup; animasi .dialog-anim di app.css).
     Di jendela itu, klik satu cabor menampilkan hasil pertandingannya dari Jadwal & hasil. --}}
<div class="overflow-x-auto">
  <table class="w-full border-collapse text-sm tabular-nums">
    <caption class="sr-only">Klasemen perolehan medali Porprov XV Sulawesi Tenggara 2026</caption>
    <thead>
      <tr class="align-bottom text-[10px] font-semibold uppercase tracking-normal text-slate-500 sm:text-[11px] sm:tracking-[0.12em]">
        <th scope="col" class="w-10 py-3 pl-3 text-left sm:w-14 sm:pl-5 lg:pl-6">#</th>
        <th scope="col" class="py-3 text-left">Kontingen</th>
        <th scope="col" class="hidden w-[20%] py-3 md:table-cell"><span class="sr-only">Komposisi medali</span></th>
        @foreach ($medali as $m)
          <th scope="col" class="w-12 py-3 text-center sm:w-[4.5rem]">
            <span class="inline-flex flex-col items-center gap-1">
              <span class="size-3.5 rounded-full bg-gradient-to-b {{ $m['gradien'] }} ring-1 ring-black/5" aria-hidden="true"></span>
              {{ $m['label'] }}
            </span>
          </th>
        @endforeach
        <th scope="col" class="w-12 py-3 pr-3 text-center sm:w-[4.5rem] sm:pr-5 lg:pr-6">Total</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($klasemen as $i => $baris)
        @php
          $tersembunyi = $ringkas > 0 && $i >= $ringkas && ! $baris['is_kendari'];
          $lencana = $medali[['emas', 'perak', 'perunggu'][($baris['peringkat'] ?? 0) - 1] ?? ''] ?? null;
        @endphp
        <tr data-nama="{{ mb_strtolower($baris['nama']) }}"
          x-show="kataKunci ? $el.dataset.nama.includes(kataKunci) : (semua || {{ $tersembunyi ? 'false' : 'true' }})"
          @if ($tersembunyi) x-cloak @endif
          @if ($baris['is_kendari'] && $dirinci) x-on:click="rinci = null; $refs.caborKendari.showModal()" @endif
          @class([
            'border-t border-black/5 transition-colors',
            'bg-[#FFF6DD]' => $baris['is_kendari'],
            'cursor-pointer hover:bg-[#FCEDC4]' => $baris['is_kendari'] && $dirinci,
            'hover:bg-krem/70' => ! $baris['is_kendari'],
          ])>
          <td class="py-3 pl-3 sm:pl-5 lg:pl-6">
            @if ($lencana && $baris['total'] > 0)
              <span class="flex size-7 items-center justify-center rounded-full bg-gradient-to-b {{ $lencana['gradien'] }} text-xs font-bold {{ $lencana['teks'] }} shadow-[0_2px_6px_rgb(0_0_0/0.18)] ring-2 ring-white sm:size-8 sm:text-sm">
                {{ $baris['peringkat'] }}
              </span>
            @else
              <span class="flex size-7 items-center justify-center text-sm font-semibold text-slate-500 sm:size-8">{{ $baris['peringkat'] ?? '–' }}</span>
            @endif
          </td>
          <th scope="row" class="py-3 pr-2 text-left font-semibold leading-snug text-tinta sm:pr-3">
            <span class="flex items-center gap-2.5">
              @if ($urlLambang = $lambang($baris['slug']))
                <img src="{{ $urlLambang }}" alt="" width="32" height="32" loading="lazy" decoding="async"
                  class="hidden size-8 shrink-0 object-contain sm:block">
              @else
                <span aria-hidden="true" @class([
                  'hidden size-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold sm:flex',
                  'bg-main text-white' => $baris['is_kendari'],
                  'bg-krem-tua text-main' => ! $baris['is_kendari'],
                ])>{{ $monogram($baris['nama']) }}</span>
              @endif
              <span class="min-w-0">
                @if ($baris['is_kendari'] && $dirinci)
                  {{-- Klik tombol ini ikut menjalankan x-on:click baris (bubbling); tombol membuat baris bisa dibuka keyboard. --}}
                  <button type="button" aria-haspopup="dialog" class="block text-left font-semibold underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                    {{ $baris['nama'] }}
                    <span class="mt-0.5 flex items-center gap-0.5 whitespace-nowrap text-xs font-semibold text-nthmain">Per cabor <x-ikon name="chevron-right" class="size-3.5" /></span>
                  </button>
                @else
                  <span class="block">{{ $baris['nama'] }}</span>
                @endif
                {{-- Ponsel/tablet kecil: bar komposisi di bawah nama. --}}
                <span class="mt-1.5 flex h-1.5 overflow-hidden rounded-full bg-krem-tua md:hidden" style="width: {{ round($baris['total'] / $maks * 100, 1) }}%" aria-hidden="true">
                  @foreach ($medali as $kunci => $m)
                    @if ($baris['total'] > 0)
                      <span style="width: {{ round($baris[$kunci] / $baris['total'] * 100, 1) }}%; background: {{ $m['warna'] }}"></span>
                    @endif
                  @endforeach
                </span>
              </span>
            </span>
          </th>
          <td class="hidden pr-5 md:table-cell" aria-hidden="true">
            <span class="flex h-2 overflow-hidden rounded-full bg-krem-tua" style="width: {{ max(2, round($baris['total'] / $maks * 100, 1)) }}%">
              @foreach ($medali as $kunci => $m)
                @if ($baris['total'] > 0)
                  <span style="width: {{ round($baris[$kunci] / $baris['total'] * 100, 1) }}%; background: {{ $m['warna'] }}"></span>
                @endif
              @endforeach
            </span>
          </td>
          @foreach (array_keys($medali) as $kunci)
            <td class="py-3 text-center text-sm font-semibold text-tinta sm:text-base">{{ $baris[$kunci] }}</td>
          @endforeach
          <td class="py-3 pr-3 text-center text-sm font-bold text-main sm:pr-5 sm:text-base lg:pr-6">{{ $baris['total'] }}</td>
        </tr>
      @endforeach
      <tr x-show="! adaHasil" x-cloak>
        <td colspan="7" class="border-t border-black/5 px-5 py-8 text-center text-sm text-slate-600">
          Tidak ada kab/kota yang cocok dengan "<span x-text="kataKunci"></span>".
        </td>
      </tr>
    </tbody>
    <tfoot>
      <tr class="border-t-2 border-black/10 bg-krem/70">
        <td class="py-3 pl-3 sm:pl-5 lg:pl-6"></td>
        <th scope="row" class="py-3 pr-2 text-left text-[10px] font-semibold uppercase tracking-wide text-slate-600 sm:text-[11px] sm:tracking-[0.12em]">Total seluruh kontingen</th>
        <td class="hidden md:table-cell"></td>
        @foreach (array_keys($medali) as $kunci)
          <td class="py-3 text-center text-sm font-semibold text-tinta sm:text-base">{{ number_format($total[$kunci], 0, ',', '.') }}</td>
        @endforeach
        <td class="py-3 pr-3 text-center text-sm font-bold text-main sm:pr-5 sm:text-base lg:pr-6">{{ number_format($total['total'], 0, ',', '.') }}</td>
      </tr>
    </tfoot>
  </table>

  @if ($dirinci)
    <dialog x-ref="caborKendari" aria-labelledby="judul-cabor-kendari" x-on:click="$event.target === $el && $el.close()"
      class="dialog-anim max-h-[min(40rem,calc(100dvh-2rem))] w-[calc(100%-2rem)] max-w-lg flex-col overflow-hidden rounded-[2rem] bg-white p-0 text-tinta shadow-2xl backdrop:bg-tinta/50 open:flex">
      <div class="flex items-center gap-3 border-b border-black/5 py-4 pl-5 pr-3 sm:pl-6">
        @if ($urlLambang = $lambang(\App\Support\Porprov::SLUG_KENDARI))
          <img src="{{ $urlLambang }}" alt="" width="40" height="40" class="size-10 shrink-0 object-contain">
        @endif
        <div class="min-w-0 flex-1">
          <h2 id="judul-cabor-kendari" class="text-base font-semibold leading-tight sm:text-lg">Medali Kota Kendari per cabor</h2>
          <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">{{ $status }} Porprov XV Sultra 2026</p>
        </div>
        <button type="button" x-on:click="$refs.caborKendari.close()" class="flex size-11 shrink-0 items-center justify-center rounded-full text-slate-600 transition hover:bg-krem hover:text-tinta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
          <x-ikon name="x" class="size-5" /><span class="sr-only">Tutup</span>
        </button>
      </div>

      <div x-ref="gulirCabor" tabindex="-1" class="min-h-0 flex-1 overflow-y-auto overscroll-contain focus:outline-none">
        {{-- Tampilan 1: daftar cabor. Klik baris (nama atau angkanya) membuka hasil pertandingan cabor itu; tombol di
             nama cabor membuat baris bisa dibuka keyboard (kliknya ikut menjalankan x-on:click baris). --}}
        <div x-show="! rinci">
          <table class="w-full border-collapse text-sm tabular-nums">
            <caption class="sr-only">Perolehan medali Kota Kendari per cabang olahraga</caption>
            <thead class="sticky top-0 bg-white">
              <tr class="align-bottom text-[10px] font-semibold uppercase tracking-normal text-slate-500 sm:text-[11px] sm:tracking-[0.12em]">
                <th scope="col" class="py-3 pl-5 text-left sm:pl-6">Cabor</th>
                @foreach ($medali as $m)
                  <th scope="col" class="w-12 py-3 text-center sm:w-[4.5rem]">
                    <span class="inline-flex flex-col items-center gap-1">
                      <span class="size-3 rounded-full bg-gradient-to-b {{ $m['gradien'] }} ring-1 ring-black/5" aria-hidden="true"></span>
                      {{ $m['label'] }}
                    </span>
                  </th>
                @endforeach
                <th scope="col" class="w-12 py-3 pr-4 text-center sm:w-[4.5rem] sm:pr-6">Total</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($caborKendari as $c)
                <tr x-on:click="lihatRinci(@js($c['cabor']))" class="cursor-pointer border-t border-black/5 transition-colors hover:bg-krem/70">
                  <th scope="row" class="py-2.5 pl-5 pr-2 text-left font-semibold leading-snug sm:pl-6">
                    <button type="button" class="inline-flex items-center gap-1 text-left font-semibold underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                      {{ $c['cabor'] }} <x-ikon name="chevron-right" class="size-3.5 shrink-0 text-nthmain" /><span class="sr-only">, lihat hasil pertandingan</span>
                    </button>
                  </th>
                  @foreach (array_keys($medali) as $kunci)
                    <td @class(['py-2.5 text-center', 'font-semibold text-tinta' => $c[$kunci] > 0, 'text-slate-400' => $c[$kunci] === 0])>{{ $c[$kunci] }}</td>
                  @endforeach
                  <td class="py-2.5 pr-4 text-center font-bold text-main sm:pr-6">{{ $c['total'] }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot>
              <tr class="border-t-2 border-black/10 bg-krem/70">
                <th scope="row" class="py-3 pl-5 pr-2 text-left text-[10px] font-semibold uppercase tracking-wide text-slate-600 sm:pl-6 sm:text-[11px] sm:tracking-[0.12em]">Total Kota Kendari</th>
                @foreach (array_keys($medali) as $kunci)
                  <td class="py-3 text-center font-semibold text-tinta">{{ $caborKendari->sum($kunci) }}</td>
                @endforeach
                <td class="py-3 pr-4 text-center font-bold text-main sm:pr-6">{{ $caborKendari->sum('total') }}</td>
              </tr>
            </tfoot>
          </table>
          <p class="px-5 py-4 text-xs text-slate-600 sm:px-6">
            {{ $caborKendari->count() }} cabor sudah menyumbang medali; cabor lain belum. Klik cabor untuk melihat hasil pertandingannya. Sumber: rekap perolehan medali Kota Kendari.
          </p>
        </div>

        {{-- Tampilan 2: hasil pertandingan satu cabor. Rekap medali tidak terhubung dengan Jadwal & hasil, jadi daftarnya
             dicari menurut nama cabor (App\Support\Porprov::hasilPerCabor): pertandingan yang sudah ada hasilnya, peraih
             medali dulu. Pembungkusnya memakai atribut hidden (bukan x-show, yang baru tampil lewat setTimeout) supaya
             tombol kembali sudah terlihat saat lihatRinci() memindahkan fokus ke sana. --}}
        <div hidden x-bind:hidden="! rinci">
          <div class="sticky top-0 z-10 border-b border-black/5 bg-white px-3 py-1.5 sm:px-4">
            <button type="button" x-ref="kembaliCabor" x-on:click="lihatRinci(null)" class="inline-flex min-h-10 items-center gap-1.5 rounded-full px-2.5 text-sm font-semibold text-nthmain transition hover:bg-krem focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
              <x-ikon name="arrow-left" class="size-4" /> Semua cabor
            </button>
          </div>
          @foreach ($caborKendari as $c)
            <section x-show="rinci === @js($c['cabor'])">
              <div class="px-5 pt-4 sm:px-6">
                <h3 class="text-base font-semibold leading-tight text-tinta">{{ $c['cabor'] }}</h3>
                <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm tabular-nums text-slate-700">
                  @foreach ($medali as $kunci => $m)
                    @if ($c[$kunci] > 0)
                      <span class="inline-flex items-center gap-1.5">
                        <span class="size-3 rounded-full bg-gradient-to-b {{ $m['gradien'] }} ring-1 ring-black/10" aria-hidden="true"></span>
                        {{ $c[$kunci] }} {{ mb_strtolower($m['label']) }}
                      </span>
                    @endif
                  @endforeach
                </p>
              </div>
              @if ($c['hasil']->isEmpty())
                <p class="px-5 py-5 text-sm text-slate-600 sm:px-6">Belum ada hasil pertandingan {{ $c['cabor'] }} yang tercatat di Jadwal &amp; hasil.</p>
              @else
                <p class="px-5 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-500 sm:px-6 sm:text-[11px] sm:tracking-[0.12em]">{{ $c['hasil']->count() }} hasil pertandingan</p>
                <ol class="mt-1 divide-y divide-black/[0.06]">
                  @foreach ($c['hasil'] as $h)
                    <li class="px-5 py-3 sm:px-6">
                      <p class="text-xs text-slate-500">{{ $h['tanggal'] }}{{ $h['waktu'] ? ' · ' . $h['waktu'] : '' }}{{ $h['nomor'] ? ' · ' . $h['nomor'] : '' }}</p>
                      <p class="mt-0.5 text-sm font-semibold leading-snug text-tinta">{{ $h['peserta'] }}@if ($h['lawan']) <span class="font-normal text-slate-600">vs {{ $h['lawan'] }}</span>@endif</p>
                      <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                        @if ($h['hasil'])
                          <span class="inline-flex items-center gap-1 font-semibold text-tinta">
                            @isset($ikonHasil[$h['kelompok']])
                              <x-ikon :name="$ikonHasil[$h['kelompok']][0]" class="size-4 shrink-0 {{ $ikonHasil[$h['kelompok']][1] }}" />
                            @endisset
                            {{ $h['hasil'] }}
                          </span>
                        @endif
                        @if ($h['medali'] && isset($medali[$h['medali']]))
                          <span class="inline-flex items-center gap-1 rounded-full bg-gradient-to-b px-2 py-0.5 text-xs font-semibold ring-1 ring-black/5 {{ $medali[$h['medali']]['gradien'] }} {{ $medali[$h['medali']]['teks'] }}">
                            <x-ikon name="medal" class="size-3.5" /> {{ $medali[$h['medali']]['label'] }}
                          </span>
                        @endif
                      </p>
                    </li>
                  @endforeach
                </ol>
              @endif
            </section>
          @endforeach
          <p class="border-t border-black/5 px-5 py-4 text-xs text-slate-600 sm:px-6">
            Dicari dari Jadwal &amp; hasil menurut nama cabor, hanya pertandingan yang sudah ada hasilnya. Jumlahnya bisa berbeda dari rekap medali.
          </p>
        </div>
      </div>
    </dialog>
  @endif
</div>
