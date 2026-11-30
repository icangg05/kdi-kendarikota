@props(['klasemen', 'ringkas' => 0, 'medali', 'total'])

@php
  // Total terbesar = lebar penuh bar komposisi; bar lain sebanding (gagasan bar medali dari referensi klasemen Jabar).
  $maks = max(1, (int) $klasemen->max('total'));
  // Monogram pengganti logo kontingen (belum ada aset logo resmi): huruf awal nama tanpa "Kota"/"Kab.".
  $monogram = function (string $nama): string {
    $kata = preg_split('/[\s\-]+/', trim(preg_replace('/^(Kota|Kab\.?|Kabupaten)\s+/i', '', $nama)));
    return mb_strtoupper(count($kata) > 1 ? mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1) : mb_substr($kata[0], 0, 2));
  };
@endphp

{{-- Klasemen perolehan medali semua kab/kota (seksi beranda, induknya components/porprov/perolehan-medali).
     Tiga besar berlencana emas/perak/perunggu, baris Kota Kendari disorot, bar komposisi medali per kontingen, baris total.
     Alpine dari induk: `semua` (tampilkan semua baris), `kataKunci` (pencarian nama), `adaHasil`.
     ringkas = N: tanpa pencarian, hanya N teratas + Kota Kendari yang tampil sampai `semua` bernilai true. --}}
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
          @class(['border-t border-black/5 transition-colors', 'bg-[#FFF6DD]' => $baris['is_kendari'], 'hover:bg-krem/70' => ! $baris['is_kendari']])>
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
              <span aria-hidden="true" @class([
                'hidden size-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold sm:flex',
                'bg-main text-white' => $baris['is_kendari'],
                'bg-krem-tua text-main' => ! $baris['is_kendari'],
              ])>{{ $monogram($baris['nama']) }}</span>
              <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                  {{ $baris['nama'] }}
                  @if ($baris['is_kendari'])
                    <span class="rounded-full bg-main px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Tuan rumah</span>
                  @endif
                </span>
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
</div>
