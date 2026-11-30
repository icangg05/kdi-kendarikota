{{-- Kepala kolom yang bisa diurutkan (HalamanDaftar::urutkan). --}}
@props(['kolom', 'urut' => '', 'arah' => ''])
@php($aktif = $urut === $kolom)
<button type="button" class="adm-urut" wire:click="urutkan('{{ $kolom }}')" @if ($aktif) aria-sort="{{ $arah === 'desc' ? 'descending' : 'ascending' }}" @endif>
  {{ $slot }}
  <x-ikon :name="$aktif ? ($arah === 'desc' ? 'arrow-down' : 'arrow-up') : 'arrow-up-down'" />
</button>
