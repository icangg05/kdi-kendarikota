@props([
  'nama',              // nama properti Livewire (wire:model) sekaligus id
  'label' => null,
  'wajib' => false,
  'jenis' => 'input',  // input | textarea
  'rows' => 3,
  'keterangan' => null,
  'bintang' => false,  // tandai isian wajib dengan bintang merah (form kontak beranda)
])

{{-- Isian form PPID dalam dunia beranda: label (isian opsional ditandai "(opsional)"), input/textarea 16px bulat,
     keterangan & pesan galat yang terhubung ke isian (aria-describedby, aria-invalid). --}}
@php
  $galat = $errors->first($nama);
  $idKet = $keterangan ? "ket-$nama" : null;
  $idGalat = $galat ? "galat-$nama" : null;
  $terhubung = trim(($idKet ?? '') . ' ' . ($idGalat ?? '')) ?: null;
  $kelas = [
    'w-full border-0 bg-white px-4 text-base text-tinta ring-1 transition placeholder:text-slate-500 focus:ring-2 disabled:cursor-not-allowed disabled:bg-krem disabled:text-slate-500',
    'rounded-2xl py-3' => $jenis === 'textarea',
    'h-12 rounded-full' => $jenis !== 'textarea',
    'ring-rose-600 focus:ring-rose-600' => $galat,
    'ring-black/15 focus:ring-nthmain' => ! $galat,
  ];
@endphp

<div>
  @if ($label)
    <label for="{{ $nama }}" class="mb-1.5 block text-sm font-semibold text-tinta">
      {{ $label }}@if ($wajib && $bintang)<span class="ml-0.5 text-rose-600" aria-hidden="true">*</span>@endif @unless ($wajib) <span class="font-normal text-slate-600">(opsional)</span> @endunless
    </label>
  @endif

  @if ($jenis === 'textarea')
    <textarea id="{{ $nama }}" name="{{ $nama }}" wire:model="{{ $nama }}" rows="{{ $rows }}" @required($wajib)
      @if ($terhubung) aria-describedby="{{ $terhubung }}" @endif @if ($galat) aria-invalid="true" @endif {{ $attributes->class($kelas) }}></textarea>
  @else
    <input id="{{ $nama }}" name="{{ $nama }}" wire:model="{{ $nama }}" @required($wajib)
      @if ($terhubung) aria-describedby="{{ $terhubung }}" @endif @if ($galat) aria-invalid="true" @endif {{ $attributes->merge(['type' => 'text'])->class($kelas) }} />
  @endif

  @if ($keterangan)
    <p id="{{ $idKet }}" class="mt-1.5 text-sm text-slate-600">{{ $keterangan }}</p>
  @endif
  @if ($galat)
    <p id="{{ $idGalat }}" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-rose-700"><x-ikon name="alert-circle" class="mt-0.5 size-4 shrink-0" />{{ $galat }}</p>
  @endif
</div>
