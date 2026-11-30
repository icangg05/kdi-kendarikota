@props([
  'id',
  'label',                // nama saringan (dibaca pembaca layar bersama pilihan aktif)
  'opsi' => [],           // [['nilai' => ..., 'label' => ..., 'jumlah' => ?int], ...]
  'semua' => null,        // label opsi kosong ("Semua …"); null = tanpa opsi kosong
  'nilai' => null,        // nilai awal (sebelum Alpine/Livewire menyambung)
  'cari' => 'Cari…',      // placeholder kolom cari
  'padat' => false,       // tinggi 44px (bilah saringan tabel data)
  'labelTampil' => false, // label terlihat di atas tombol (bukan hanya untuk pembaca layar)
  'kosong' => null,       // teks tombol saat belum memilih, tidak ikut daftar (mis. "Pilih subjek…"), tampil redup
  'galat' => false,       // isian form bermasalah: aria-invalid (bingkai merah lewat aria-[invalid=true]:)
  'terhubung' => null,    // id keterangan/pesan galat untuk aria-describedby
])

@php
  $data = collect($opsi)->map(fn ($o) => ['v' => (string) $o['nilai'], 'l' => (string) $o['label'], 'n' => $o['jumlah'] ?? null])->values();
  if ($semua !== null) {
    $data->prepend(['v' => '', 'l' => $semua, 'n' => null]);
  }
  $terpilih = $data->firstWhere('v', (string) ($nilai ?? ''));
  $awal = $terpilih['l'] ?? $kosong ?? $data->first()['l'] ?? '';
@endphp

{{-- Pilihan bersaringan (lihat Alpine "pilihCari" di resources/js/app.js). Atribut tambahan (wire:model.live, wire:key,
     x-on:pilih, kelas lebar) jatuh ke elemen akar. --}}
<div x-data="pilihCari({ id: @js($id), opsi: @js($data), nilai: @js((string) ($nilai ?? '')), kosong: @js($kosong) })" x-modelable="nilai"
  x-on:keydown.escape="buka && ($event.stopPropagation(), tutup())" x-on:focusout="$root.contains($event.relatedTarget) || tutup(false)" x-on:click.outside="tutup(false)"
  {{ $attributes->class('relative') }}>
  <span id="{{ $id }}-label" @class(['mb-1 block text-xs font-semibold text-slate-600' => $labelTampil, 'sr-only' => ! $labelTampil])>{{ $label }}</span>
  <button type="button" id="{{ $id }}" x-ref="tombol" aria-haspopup="listbox" aria-expanded="false" :aria-expanded="buka.toString()" aria-controls="{{ $id }}-panel" aria-labelledby="{{ $id }}-label {{ $id }}"
    x-on:click="buka ? tutup() : bukaPanel()" x-on:keydown.arrow-down.prevent="bukaPanel()" x-on:keydown.arrow-up.prevent="bukaPanel()"
    @if ($galat) aria-invalid="true" @endif @if ($terhubung) aria-describedby="{{ $terhubung }}" @endif
    :class="buka ? 'ring-2 ring-nthmain' : 'ring-1 ring-black/10 hover:ring-black/20'"
    class="flex {{ $padat ? 'h-11' : 'h-12' }} w-full items-center gap-2 rounded-full bg-white pl-4 pr-3.5 text-left text-base text-tinta ring-1 ring-black/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain aria-[invalid=true]:ring-rose-600">
    <span class="min-w-0 flex-1 truncate" :class="!terpilih && @js((bool) $kosong) && 'text-slate-500'" x-text="labelTerpilih">{{ $awal }}</span>
    <x-ikon name="chevron-down" class="size-4 shrink-0 text-slate-500 transition-transform duration-200" ::class="buka && 'rotate-180'" />
  </button>

  <div id="{{ $id }}-panel" x-show="buka" x-cloak
    x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="-translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition duration-100 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="absolute inset-x-0 top-full z-30 mt-2 overflow-hidden rounded-3xl bg-white shadow-[0_24px_48px_-20px_rgb(20_22_27/0.4)] ring-1 ring-black/10 sm:min-w-[22rem]">
    <div class="relative border-b border-black/[0.06] p-2">
      <x-ikon name="search" class="pointer-events-none absolute left-5 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
      <input x-ref="cari" type="text" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="{{ $id }}-daftar" :aria-activedescendant="aktifId"
        aria-label="{{ $cari }}" placeholder="{{ $cari }}" autocomplete="off" enterkeyhint="done" x-model="kata" x-on:input="aktif = 0"
        x-on:keydown.arrow-down.prevent="gerak(1)" x-on:keydown.arrow-up.prevent="gerak(-1)" x-on:keydown.home.prevent="ujung(false)" x-on:keydown.end.prevent="ujung(true)"
        x-on:keydown.enter.prevent="pilihAktif()" x-on:keydown.tab="tutup(false)"
        class="h-11 w-full rounded-full border-0 bg-krem pl-10 pr-4 text-base text-tinta placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
    </div>
    <ul id="{{ $id }}-daftar" x-ref="daftar" role="listbox" aria-labelledby="{{ $id }}-label" x-on:mousedown.prevent
      class="max-h-72 overflow-y-auto overscroll-contain p-2 [scrollbar-color:theme(colors.slate.300)_transparent] [scrollbar-width:thin]">
      <template x-for="(o, i) in tersaring" :key="o.v">
        <li :id="'{{ $id }}-o-' + i" :data-i="i" role="option" :aria-selected="(o.v === String(nilai ?? '')).toString()" x-on:click="pilih(o)" x-on:mousemove="aktif = i"
          :class="i === aktif ? 'bg-krem' : ''" class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-2xl px-3 py-2 text-sm leading-snug text-tinta">
          <x-ikon name="check" class="size-4 shrink-0 text-nthmain" ::class="o.v === String(nilai ?? '') ? '' : 'invisible'" />
          <span class="min-w-0 flex-1" :class="o.v === String(nilai ?? '') && 'font-semibold'" x-text="o.l"></span>
          <span x-show="o.n !== null" class="shrink-0 text-xs tabular-nums text-slate-600" x-text="o.n"></span>
        </li>
      </template>
      <li x-show="!tersaring.length" role="presentation" class="px-3 py-6 text-center text-sm text-slate-600">Tidak ada yang cocok dengan “<span x-text="kata"></span>”.</li>
    </ul>
  </div>
</div>
