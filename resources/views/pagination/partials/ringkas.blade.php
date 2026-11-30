{{--
    Paginasi ringkas (mengikuti desain referensi proyek sppd-update), dipakai semua paginasi publik:

        Menampilkan 176–200 dari 445 data          [←] [8] [→]   Halaman [ 8 ] dari 18

    Tanpa deretan nomor halaman (hanya panah + halaman aktif). Kolom "Halaman" bisa diketik lalu Enter (atau keluar dari
    kolom) untuk lompat; angka di luar rentang dijepit ke 1..terakhir. Ringkasan disembunyikan di ponsel.

    Variabel:
    - $paginator
    - $satuan     kata benda ringkasan ("data", "dokumen", "video", …)
    - $gulir      skrip JS yang dijalankan setelah pindah halaman (mis. gulir ke puncak daftar)
--}}
@php
  $satuan = $satuan ?? 'data';
  $gulir = $gulir ?? '';
  $nama = $paginator->getPageName();
  $kini = $paginator->currentPage();
  $akhir = $paginator->lastPage();
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  // Panah berbingkai agar jelas terlihat sebagai tombol; 40px di ponsel (area ketuk), 36px di desktop.
  $dasarPanah = 'inline-flex size-10 shrink-0 items-center justify-center rounded-lg transition sm:size-9';
  $kelasPanah = $dasarPanah . ' bg-white text-tinta ring-1 ring-black/15 shadow-[0_1px_2px_rgb(20_22_27/0.06)] hover:bg-krem hover:text-nthmain hover:ring-nthmain/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain active:scale-95 disabled:opacity-50';
  $kelasPanahMati = $dasarPanah . ' cursor-not-allowed bg-krem/60 text-slate-300 ring-1 ring-black/5';
@endphp

<nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
  <p class="hidden text-sm text-slate-600 sm:block">
    Menampilkan
    <span class="font-semibold tabular-nums text-tinta">{{ $angka($paginator->firstItem() ?? 0) }}–{{ $angka($paginator->lastItem() ?? 0) }}</span>
    dari <span class="font-semibold tabular-nums text-tinta">{{ $angka($paginator->total()) }}</span> {{ $satuan }}
  </p>

  <div class="flex w-full items-center justify-between gap-4 sm:ml-auto sm:w-auto sm:justify-end">
    <div class="flex items-center gap-1.5">
      @if ($paginator->onFirstPage())
        <span aria-disabled="true" aria-label="Halaman sebelumnya" class="{{ $kelasPanahMati }}"><x-ikon name="arrow-left" class="size-4" /></span>
      @else
        <button type="button" wire:click="previousPage('{{ $nama }}')" x-on:click="{{ $gulir }}" wire:loading.attr="disabled" rel="prev" aria-label="Halaman sebelumnya" class="{{ $kelasPanah }}">
          <x-ikon name="arrow-left" class="size-4" />
        </button>
      @endif

      <span aria-current="page" class="inline-flex h-10 min-w-10 shrink-0 items-center justify-center rounded-lg bg-main px-2.5 text-sm font-bold tabular-nums text-white shadow-[0_1px_2px_rgb(20_22_27/0.12)] sm:h-9 sm:min-w-9">{{ $kini }}</span>

      @if (! $paginator->hasMorePages())
        <span aria-disabled="true" aria-label="Halaman berikutnya" class="{{ $kelasPanahMati }}"><x-ikon name="arrow-right" class="size-4" /></span>
      @else
        <button type="button" wire:click="nextPage('{{ $nama }}')" x-on:click="{{ $gulir }}" wire:loading.attr="disabled" rel="next" aria-label="Halaman berikutnya" class="{{ $kelasPanah }}">
          <x-ikon name="arrow-right" class="size-4" />
        </button>
      @endif
    </div>

    {{-- Lompat ke halaman. wire:key memuat nomor halaman agar isian dibuat ulang (nilainya ikut) setiap pindah halaman. --}}
    <div wire:key="paginasi-{{ $nama }}-lompat-{{ $kini }}"
      x-data="{
        kini: {{ $kini }},
        akhir: {{ $akhir }},
        tuju(el) {
          let n = parseInt(el.value, 10);
          if (isNaN(n)) { el.value = this.kini; return null; }
          n = Math.min(Math.max(n, 1), this.akhir);
          el.value = n;
          return n === this.kini ? null : n;
        },
      }"
      class="flex items-center gap-2 text-sm text-slate-600">
      <label class="flex items-center gap-2">
        Halaman
        <input type="number" inputmode="numeric" min="1" max="{{ $akhir }}" value="{{ $kini }}"
          x-on:focus="$el.select()" x-on:keydown.enter.prevent="$el.blur()"
          x-on:change="const n = tuju($el); if (n) { $wire.gotoPage(n, '{{ $nama }}'); {{ $gulir }} }"
          class="h-10 w-16 rounded-lg border-0 bg-white px-1.5 text-center text-base font-semibold tabular-nums text-tinta ring-1 ring-black/15 transition [appearance:textfield] focus:ring-2 focus:ring-nthmain sm:h-9 sm:w-14 sm:text-sm [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" />
      </label>
      <span>dari <span class="font-semibold tabular-nums text-tinta">{{ $angka($akhir) }}</span></span>
    </div>
  </div>
</nav>
