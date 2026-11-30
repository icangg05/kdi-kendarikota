@props([
  'label',
  'kolom' => null,   // kunci urutan (lihat WithTabelData::kolomUrut); null = kolom tidak bisa diurutkan
  'urut' => null,    // kolom yang sedang dipakai mengurutkan
  'arah' => null,    // asc | desc
  'kanan' => false,  // rata kanan (angka)
])

{{-- Kepala kolom tabel data. Kolom yang bisa diurutkan berupa tombol (aria-sort pada <th>); panah menunjukkan arah aktif. --}}
@php
  $aktif = $kolom && $urut === $kolom;
@endphp

<th scope="col" @if ($kolom) aria-sort="{{ $aktif ? ($arah === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif
  {{ $attributes->class(['whitespace-nowrap px-3 py-2.5 font-semibold text-slate-700', 'text-right' => $kanan]) }}>
  @if ($kolom)
    <button type="button" wire:click="urutkan('{{ $kolom }}')" title="Urutkan menurut {{ strtolower($label) }}"
      @class(['group -mx-1 inline-flex items-center gap-1 rounded-md px-1 py-0.5 transition hover:text-nthmain focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain', 'flex-row-reverse' => $kanan, 'text-nthmain' => $aktif])>
      {{ $label }}
      <x-ikon :name="$aktif ? ($arah === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'"
        @class(['size-3.5 shrink-0', 'text-slate-400 group-hover:text-nthmain' => ! $aktif]) />
    </button>
  @else
    {{ $label }}
  @endif
</th>
