@props([
  'paginator',
  'idCari',
  'placeholder' => 'Cari judul',
  'labelCari' => 'Cari',
  'satuan' => 'dokumen',
  'keterangan' => null,      // tambahan ringkasan, mis. " dari BKAD"
  'reset' => false,          // ada pencarian/saringan/urutan aktif: tampilkan tombol Reset (WithTabelData::hapusSaringan)
  'dari' => '',
  'sampai' => '',
  'labelTanggal' => 'Terbit',
  'slotLebar' => false,      // slot berisi dua saringan (mis. tahun + jenis Laporan Keuangan): kolomnya diperlebar di layar besar
])

{{-- Bilah atas tabel data: cari, saringan tambahan (slot, mis. perangkat daerah/tahun), rentang tanggal; lalu ringkasan
     jumlah hasil + konteks saringan + tombol Reset dan pilihan jumlah baris ("Menampilkan x–y dari z" ada di paginasi). Properti Livewire: cari, dari, sampai, perHalaman. --}}
@php
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  $hariIni = now('Asia/Makassar')->toDateString();
  $kelasLabel = 'mb-1 block text-xs font-semibold text-slate-600';
  $kelasIsian = 'h-11 w-full rounded-full border-0 bg-white px-4 text-base text-tinta ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain';
@endphp

<div class="border-b border-black/[0.08] p-3 sm:p-4">
  <div @class([
    'grid grid-cols-2 gap-3 lg:items-end',
    'lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1.1fr)_minmax(0,0.75fr)_minmax(0,0.75fr)]' => ! $slotLebar,
    'lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1.7fr)_minmax(0,0.7fr)_minmax(0,0.7fr)]' => $slotLebar,
  ])>
    <form role="search" x-on:submit.prevent class="col-span-2 lg:col-span-1">
      <label for="{{ $idCari }}" class="{{ $kelasLabel }}">{{ $labelCari }}</label>
      <div class="relative">
        <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
        <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 animate-spin text-nthmain" />
        <input id="{{ $idCari }}" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off" placeholder="{{ $placeholder }}" class="{{ $kelasIsian }} pl-10" />
      </div>
    </form>
    <div class="col-span-2 empty:hidden lg:col-span-1">{{ $slot }}</div>
    <div>
      <label for="{{ $idCari }}-dari" class="{{ $kelasLabel }}">{{ $labelTanggal }} dari</label>
      <input id="{{ $idCari }}-dari" type="date" wire:model.live="dari" max="{{ $sampai ?: $hariIni }}" class="{{ $kelasIsian }} px-3 tabular-nums sm:px-4" />
    </div>
    <div>
      <label for="{{ $idCari }}-sampai" class="{{ $kelasLabel }}">sampai</label>
      <input id="{{ $idCari }}-sampai" type="date" wire:model.live="sampai" min="{{ $dari }}" max="{{ $hariIni }}" class="{{ $kelasIsian }} px-3 tabular-nums sm:px-4" />
    </div>
  </div>
</div>

<div class="flex flex-col gap-2 border-b border-black/[0.08] px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between sm:px-4">
  <p aria-live="polite" class="text-sm text-slate-600">
    @if ($paginator->total())
      <span class="font-semibold tabular-nums text-tinta">{{ $angka($paginator->total()) }}</span> {{ $satuan }}{{ $keterangan }}
    @else
      Tidak ada {{ $satuan }}{{ $keterangan }}
    @endif
    @if ($reset)
      · <button type="button" wire:click="hapusSaringan" title="Hapus pencarian, saringan, dan urutan kolom"
          class="inline-flex items-center gap-1 align-baseline font-semibold text-nthmain underline-offset-4 hover:underline"><x-ikon name="rotate-ccw" class="size-3.5 self-center" />Reset</button>
    @endif
  </p>
  <label class="flex shrink-0 items-center gap-2 text-sm text-slate-600">
    Baris per halaman
    <select wire:model.live="perHalaman" class="h-9 rounded-lg border-0 bg-white py-0 pl-3 pr-8 text-sm font-semibold tabular-nums text-tinta ring-1 ring-black/10 focus:ring-2 focus:ring-nthmain">
      @foreach (\App\Support\TabelData::PER_HALAMAN as $n)
        <option value="{{ $n }}">{{ $n }}</option>
      @endforeach
    </select>
  </label>
</div>
