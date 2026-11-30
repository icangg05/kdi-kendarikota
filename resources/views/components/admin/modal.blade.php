{{-- Dialog yang dirender server: taruh di dalam @if, tutup lewat aksi Livewire $tutup. Isi = slot, tombol = slot kaki. --}}
@props(['judul', 'keterangan' => null, 'ukuran' => null, 'tutup' => 'tutup'])
<div class="adm-modal" role="dialog" aria-modal="true" aria-labelledby="judul-modal" x-data="modalAdmin(@js($tutup))" wire:keydown.escape.window="{{ $tutup }}">
  <div @class(['adm-modal__kotak', 'adm-modal__kotak--' . $ukuran => $ukuran]) x-on:click.outside="$wire.{{ $tutup }}()">
    <div class="adm-modal__kepala">
      <div>
        <h2 id="judul-modal">{{ $judul }}</h2>
        @if ($keterangan)
          <p>{{ $keterangan }}</p>
        @endif
      </div>
      <button type="button" class="adm-tombol-ikon" wire:click="{{ $tutup }}" aria-label="Tutup"><x-ikon name="x" /></button>
    </div>
    <div class="adm-modal__isi">{{ $slot }}</div>
    @isset($kaki)
      <div class="adm-modal__kaki">{{ $kaki }}</div>
    @endisset
  </div>
</div>
