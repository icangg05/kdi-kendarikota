{{-- Kaki tabel: rentang data, jumlah per halaman, nomor halaman (WithPagination). `halaman` = nama paginator kedua
     (mis. daftar di modal); tombolnya mengganti halaman itu saja dan menggulir isi modal ke atas. --}}
@props(['data', 'perHalaman' => true, 'halaman' => 'page'])
@php
  $nama = $halaman === 'page' ? null : $halaman;
  $akhir = $data->lastPage();
  $kini = $data->currentPage();
  $nomor = collect([1, $kini - 1, $kini, $kini + 1, $akhir])->filter(fn ($n) => $n >= 1 && $n <= $akhir)->unique()->sort()->values();
@endphp
@if ($data->total() > 0)
  <div class="adm-hal">
    <span>Menampilkan {{ number_format($data->firstItem(), 0, ',', '.') }}–{{ number_format($data->lastItem(), 0, ',', '.') }} dari {{ number_format($data->total(), 0, ',', '.') }}</span>
    <div class="adm-hal__kanan">
      @if ($perHalaman)
        <label class="adm-hal__per">
          Per halaman
          <select class="adm-pilihan" wire:model.live="perHalaman">
            @foreach (\App\Livewire\Admin\HalamanDaftar::PILIHAN_PER_HALAMAN as $n)
              <option value="{{ $n }}">{{ $n }}</option>
            @endforeach
          </select>
        </label>
      @endif
      @if ($akhir > 1)
        <nav class="adm-hal__nomor" aria-label="Halaman" @if ($nama) x-on:click="$el.closest('.adm-modal__isi')?.scrollTo({ top: 0 })" @endif>
          <button type="button" wire:click="{{ $nama ? "previousPage('$nama')" : 'previousPage' }}" @disabled($kini === 1) aria-label="Halaman sebelumnya"><x-ikon name="chevron-left" /></button>
          @foreach ($nomor as $i => $n)
            @if ($i > 0 && $n - $nomor[$i - 1] > 1)
              <span aria-hidden="true">…</span>
            @endif
            @if ($n === $kini)
              <span aria-current="page">{{ $n }}</span>
            @else
              <button type="button" wire:click="{{ $nama ? "gotoPage($n, '$nama')" : "gotoPage($n)" }}" aria-label="Halaman {{ $n }}">{{ $n }}</button>
            @endif
          @endforeach
          <button type="button" wire:click="{{ $nama ? "nextPage('$nama')" : 'nextPage' }}" @disabled($kini === $akhir) aria-label="Halaman berikutnya"><x-ikon name="chevron-right" /></button>
        </nav>
      @endif
    </div>
  </div>
@endif
