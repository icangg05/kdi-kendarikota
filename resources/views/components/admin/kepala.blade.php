{{-- Kepala halaman: judul, keterangan satu baris, aksi di kanan (slot), tautan kembali opsional. --}}
@props(['judul', 'keterangan' => null, 'kembali' => null, 'labelKembali' => 'Kembali'])
<header class="adm-kepala">
  <div class="adm-kepala__teks">
    @if ($kembali)
      <a href="{{ $kembali }}" wire:navigate class="adm-kembali"><x-ikon name="arrow-left" /> {{ $labelKembali }}</a>
    @endif
    <h1>{{ $judul }}</h1>
    @if ($keterangan)
      <p>{{ $keterangan }}</p>
    @endif
  </div>
  @if ($slot->isNotEmpty())
    <div class="adm-kepala__aksi">{{ $slot }}</div>
  @endif
</header>
