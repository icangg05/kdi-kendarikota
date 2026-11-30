{{-- Keadaan kosong tabel: bedakan "belum ada data" dan "pencarian tidak menemukan apa pun". --}}
@props(['cari' => '', 'ikon' => 'inbox', 'judul', 'teks' => null])
@if (trim($cari) !== '')
  <x-admin.kosong ikon="search" judul="Tidak ada yang cocok dengan “{{ $cari }}”" teks="Periksa ejaan atau coba kata lain.">
    <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="$set('cari', '')">Hapus pencarian</button>
  </x-admin.kosong>
@else
  <x-admin.kosong :ikon="$ikon" :judul="$judul" :teks="$teks">{{ $slot }}</x-admin.kosong>
@endif
