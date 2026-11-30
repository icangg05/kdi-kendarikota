@props(['jenis' => null, 'ikon' => null])
<span {{ $attributes->class(['adm-lencana', 'adm-lencana--' . $jenis => $jenis]) }}>@if ($ikon)<x-ikon :name="$ikon" />@endif{{ $slot }}</span>
