{{-- Merek panel: lambang kota, nama situs, nama panel beraksen serif (warna mengikuti tempatnya). --}}
@props(['panel'])
<a href="{{ $panel->rute('dasbor') }}" wire:navigate class="adm-merek">
  <img src="{{ asset('img/kdi-logo-plate.png') }}" alt="" width="30" height="28">
  <span class="adm-merek__teks">
    <span class="adm-merek__situs">kendarikota.go.id</span>
    <span class="adm-merek__panel">{{ $panel->nama }}</span>
  </span>
</a>
