{{-- Kotak centang kepala tabel: centang/lepas semua baris di halaman ini. --}}
@props(['data', 'terpilih' => []])
@php
  $id = $data->getCollection()->modelKeys();
  $semua = $id !== [] && count(array_diff(array_map('strval', $id), array_map('strval', $terpilih))) === 0;
@endphp
<th class="kolom-pilih" scope="col">
  <input type="checkbox" class="adm-centang" aria-label="Pilih semua di halaman ini" @checked($semua) @disabled($id === []) wire:click="pilihHalaman(@js($id))">
</th>
