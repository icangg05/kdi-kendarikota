{{-- Bilah alat di atas tabel: kotak cari (wire:model.live $cari), tombol Reset (bila $reset: ada pencarian, urutan, atau
     saringan aktif; HalamanDaftar::resetFilter), jumlah terpilih + hapus, filter di slot. --}}
@props(['placeholder' => 'Cari…', 'terpilih' => 0, 'bolehHapus' => true, 'cari' => true, 'reset' => false])
<div class="adm-alat">
  @if ($cari)
    <label class="adm-cari">
      <span class="adm-sr">Cari</span>
      <x-ikon name="search" />
      <input type="search" class="adm-masukan" placeholder="{{ $placeholder }}" wire:model.live.debounce.400ms="cari" autocomplete="off">
    </label>
  @endif
  @if ($reset)
    <button type="button" class="adm-tombol adm-tombol--hantu adm-tombol--kecil" wire:click="resetFilter" title="Hapus pencarian, urutan kolom, dan saringan">
      <x-ikon name="rotate-ccw" /> Reset
    </button>
  @endif
  <div class="adm-alat__kanan">
    {{ $slot }}
    @if ($bolehHapus && $terpilih > 0)
      <span class="adm-terpilih">
        {{ $terpilih }} dipilih
        <button type="button" class="adm-tombol adm-tombol--bahaya adm-tombol--kecil" wire:click="konfirmasiHapusTerpilih">
          <x-ikon name="trash-2" /> Hapus
        </button>
      </span>
    @endif
  </div>
</div>
