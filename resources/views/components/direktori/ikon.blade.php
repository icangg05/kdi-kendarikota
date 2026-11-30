@props(['kode' => null])

@php
  // Kolom `icon` direktori (diisi admin) dipetakan ke ikon lucide; kode tak dikenal memakai penanda lokasi.
  $nama = [
    'walking' => 'footprints',
    'school' => 'graduation-cap',
    'hospital' => 'hospital',
    'mosque' => 'landmark',
    'shop' => 'shopping-bag',
    'hiburan' => 'ferris-wheel',
    'office' => 'building-2',
    'sports' => 'trophy',
    'transportasi' => 'bus',
  ][$kode] ?? 'map-pin';
@endphp

<x-ikon :name="$nama" {{ $attributes }} />
