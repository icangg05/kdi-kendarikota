@props(['data', 'fase', 'tautan' => null, 'status' => false])

@php
  $kendari = $data['kendari'];
  $peringkat = $kendari['peringkat'] ?? null;
  $medali = \App\Support\Porprov::MEDALI;
  $terbaru = collect($data['medaliTerbaru'] ?? [])->filter(fn (array $t) => isset($medali[$t['medali']]))->values();
@endphp

{{-- Kartu navy Kota Kendari (beranda dan /porprov2026): peringkat serif miring, bar komposisi, tiga medali, total.
     Sebelum medali pertama: hitung mundur (fase dari App\Support\Porprov::fase). Tulisan "tuan rumah" sengaja tidak
     dipakai lagi (permintaan Des 2026); nama berkas komponen dibiarkan. `status`: tampilkan
     status klasemen di kartu (halaman Porprov; di beranda status ada di judul seksi). `tautan`: [href, label] tombol putih.
     Kab/kota lain disembunyikan admin (peringkat null, lihat App\Support\Porprov::untukWeb): angka besarnya total medali,
     bukan peringkat. Di atas tombol: peraih medali terbaru (App\Support\Porprov::medaliTerbaru), dua butir terlihat dan
     sisanya digulir; lebih banyak bila kartu ditarik lebih tinggi oleh kartu di sebelahnya (permintaan Des 2026). --}}
<div class="relative h-full overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:p-7">
  <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-white/[0.06]"></span>
  <span aria-hidden="true" class="pointer-events-none absolute -bottom-20 -left-10 size-48 rounded-full bg-white/[0.04]"></span>

  <div class="relative flex h-full flex-col">
    <h3 class="text-2xl font-semibold leading-tight">Kota Kendari</h3>

    @if ($data['sudahDimulai'] && $kendari)
      <div class="mt-6 flex items-end gap-3">
        @if ($peringkat)
          <span class="font-aksen text-[5.5rem] italic leading-[0.8]">#{{ $peringkat }}</span>
          <span class="pb-1.5 text-sm leading-snug text-white/75">peringkat<br>dari {{ $data['jumlahKontingen'] }} kab/kota</span>
        @else
          <span class="font-aksen text-[5.5rem] italic leading-[0.8]">{{ $kendari['total'] }}</span>
          <span class="pb-1.5 text-sm leading-snug text-white/75">total<br>medali</span>
        @endif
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
      @if ($peringkat)
        <p class="mt-4 text-sm text-white/75">Total <b class="font-semibold text-white">{{ $kendari['total'] }}</b> medali</p>
      @endif
      @if ($status)
        <p @class(['flex items-center gap-2 text-sm text-white/75', 'mt-1' => $peringkat, 'mt-4' => ! $peringkat])>
          <span class="size-2 shrink-0 rounded-full bg-emerald-400" aria-hidden="true"></span>
          {{ $data['statusLabel'] }}{{ $data['diperbarui'] ? ' · diperbarui ' . $data['diperbarui'] : '' }}
        </p>
      @endif

      @if ($terbaru->isNotEmpty())
        {{-- Paling sedikit dua butir terlihat (2 x 3.25rem), sisanya digulir di dalam daftar (permintaan Des 2026). Bila
             kartu ini ditarik lebih tinggi oleh kartu di sebelahnya (klasemen dibuka penuh), daftar mengisi ruang itu
             sehingga tidak perlu digulir: daftar absolut di dalam `ruang` supaya isinya tidak ikut menentukan tinggi
             kartu, lalu ukur() (dipanggil x-resize) membatasi tingginya ke kelipatan satu butir, jadi tidak ada butir
             terpotong, dan mencatat apakah masih bergulir. Daftar yang bergulir diberi tabindex supaya bisa digulir
             dengan keyboard; batang gulirnya tipis dan putih transparan. --}}
        @php($bergulir = $terbaru->count() > 2)
        <div class="mt-5 flex flex-1 flex-col border-t border-white/10 pt-4"
          x-data="{
            bergulir: @js($bergulir),
            ukur() {
              const daftar = this.$refs.daftar, butir = daftar.firstElementChild.offsetHeight;
              daftar.style.maxHeight = Math.max(1, Math.floor((this.$refs.ruang.clientHeight + 1) / butir)) * butir + 'px';
              this.bergulir = daftar.scrollHeight > daftar.clientHeight + 1;
            },
          }">
          <div class="flex items-center justify-between gap-3">
            <h4 id="judul-medali-terbaru" class="text-[11px] font-semibold uppercase tracking-wide text-white/70">Medali terbaru</h4>
            <span x-show="bergulir" @unless ($bergulir) style="display: none" @endunless class="inline-flex items-center gap-1 text-[11px] text-white/70" aria-hidden="true"><x-ikon name="arrow-up-down" class="size-3" /> Geser</span>
          </div>
          <div x-ref="ruang" x-resize="ukur()" @class(['relative mt-1 flex-1', $terbaru->count() > 1 ? 'min-h-[6.5rem]' : 'min-h-[3.25rem]'])>
            <ul x-ref="daftar" aria-labelledby="judul-medali-terbaru" @if ($bergulir) tabindex="0" @endif x-bind:tabindex="bergulir ? 0 : false"
              class="absolute inset-x-0 top-0 max-h-full overflow-y-auto rounded-lg [scrollbar-color:rgb(255_255_255/0.35)_transparent] [scrollbar-width:thin] focus-visible:outline-white">
              @foreach ($terbaru as $t)
                @php($m = $medali[$t['medali']])
                <li @class(['flex h-[3.25rem] items-center gap-3 pl-0.5 pr-1.5', 'border-t border-white/10' => ! $loop->first])>
                  <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-b {{ $m['gradien'] }} {{ $m['teks'] }} ring-2 ring-white/20">
                    <x-ikon name="medal" class="size-3.5" /><span class="sr-only">{{ $m['label'] }}:</span>
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold leading-tight">{{ $t['peserta'] }}</span>
                    <span class="mt-0.5 block truncate text-xs leading-tight text-white/70">{{ $t['cabor'] }}{{ $t['nomor'] ? ' · ' . $t['nomor'] : '' }}</span>
                  </span>
                  <span class="shrink-0 text-xs tabular-nums text-white/70">{{ $t['tanggal'] }}</span>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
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
