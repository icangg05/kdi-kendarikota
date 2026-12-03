@props(['data', 'fase', 'tautan' => null, 'status' => false])

@php
  $kendari = $data['kendari'];
  $medali = \App\Support\Porprov::MEDALI;
@endphp

{{-- Kartu navy Kota Kendari (beranda dan /porprov2026): peringkat serif miring, bar komposisi, tiga medali, total.
     Sebelum medali pertama: hitung mundur (fase dari App\Support\Porprov::fase). Tulisan "tuan rumah" sengaja tidak
     dipakai lagi (permintaan Des 2026); nama berkas komponen dibiarkan. `status`: tampilkan
     status klasemen di kartu (halaman Porprov; di beranda status ada di judul seksi). `tautan`: [href, label] tombol putih. --}}
<div class="relative h-full overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:p-7">
  <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-white/[0.06]"></span>
  <span aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-10 size-48 rounded-full bg-white/[0.04]"></span>

  <div class="relative flex h-full flex-col">
    <h3 class="text-2xl font-semibold leading-tight">Kota Kendari</h3>

    @if ($data['sudahDimulai'] && $kendari && ($kendari['peringkat'] ?? null))
      <div class="mt-6 flex items-end gap-3">
        <span class="font-aksen text-[5.5rem] italic leading-[0.8]">#{{ $kendari['peringkat'] }}</span>
        <span class="pb-1.5 text-sm leading-snug text-white/75">peringkat<br>dari {{ $data['jumlahKontingen'] }} kab/kota</span>
      </div>

      @if ($kendari['total'] > 0)
        <span class="mt-6 flex h-2.5 overflow-hidden rounded-full bg-white/10" aria-hidden="true">
          @foreach ($medali as $kunci => $m)
            <span style="width: {{ round($kendari[$kunci] / $kendari['total'] * 100, 1) }}%; background: {{ $m['warna'] }}"></span>
          @endforeach
        </span>
      @endif

      <dl class="mt-4 grid grid-cols-3 gap-2">
        @foreach ($medali as $kunci => $m)
          <div class="rounded-2xl bg-white/[0.07] p-3">
            <dt class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-white/70">
              <span class="size-2.5 rounded-full" style="background: {{ $m['warna'] }}" aria-hidden="true"></span> {{ $m['label'] }}
            </dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $kendari[$kunci] }}</dd>
          </div>
        @endforeach
      </dl>
      <p class="mt-4 text-sm text-white/75">Total <b class="font-semibold text-white">{{ $kendari['total'] }}</b> medali</p>
      @if ($status)
        <p class="mt-1 flex items-center gap-2 text-sm text-white/75">
          <span class="size-2 shrink-0 rounded-full bg-emerald-400" aria-hidden="true"></span>
          {{ $data['statusLabel'] }}{{ $data['diperbarui'] ? ' · diperbarui ' . $data['diperbarui'] : '' }}
        </p>
      @endif
    @else
      @if ($fase['fase'] === 'pra')
        <p class="mt-6 inline-flex items-center gap-2 self-start rounded-full bg-white/10 px-3 py-1.5 text-sm font-semibold">
          <x-ikon name="calendar-clock" class="size-4" /> {{ $fase['hariLagi'] === 1 ? 'Besok' : $fase['hariLagi'] . ' hari lagi' }}
        </p>
      @elseif ($fase['fase'] === 'berlangsung')
        <p class="mt-6 inline-flex items-center gap-2 self-start rounded-full bg-white/10 px-3 py-1.5 text-sm font-semibold">
          <span class="size-2 rounded-full bg-emerald-400" aria-hidden="true"></span> Hari ke-{{ $fase['hariKe'] }} dari {{ $fase['jumlahHari'] }}
        </p>
      @endif
      {{-- Tanpa penanda fase (acara selesai tanpa medali tercatat), paragraf ini langsung di bawah nama. --}}
      <p @class(['text-sm leading-relaxed text-white/75', in_array($fase['fase'], ['pra', 'berlangsung']) ? 'mt-3' : 'mt-6'])>Pertandingan {{ $data['jadwalEvent'] }}. Klasemen tampil begitu medali pertama dibagikan.</p>
    @endif

    @if ($tautan)
      @php($jangkar = str_starts_with($tautan[0], '#'))
      <div class="mt-auto pt-6">
        <a href="{{ $tautan[0] }}" @unless ($jangkar) wire:navigate @endunless
          class="group flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-main transition hover:bg-krem focus-visible:outline-white">
          {{ $tautan[1] }}
          <x-ikon :name="$jangkar ? 'chevron-down' : 'arrow-right'" class="size-4 transition {{ $jangkar ? 'motion-safe:group-hover:translate-y-0.5' : 'motion-safe:group-hover:translate-x-0.5' }}" />
        </a>
      </div>
    @endif
  </div>
</div>
