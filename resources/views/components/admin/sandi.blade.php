{{-- Isian kata sandi dengan tombol mata untuk melihat/menyembunyikan isinya. Dipakai di semua isian sandi admin (login,
     Profil saya, Akun OPD). Atribut lain (wire:model, autocomplete, required, aria-*) diteruskan ke <input>. --}}
@props(['id'])
<div class="adm-sandi" x-data="{ lihat: false }">
  <input id="{{ $id }}" type="password" x-bind:type="lihat ? 'text' : 'password'" autocapitalize="off" spellcheck="false" {{ $attributes->class('adm-masukan') }}>
  <button type="button" class="adm-tombol-ikon" x-on:click="lihat = !lihat" aria-controls="{{ $id }}" aria-label="Tampilkan kata sandi"
    x-bind:aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" x-bind:title="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
    <span x-show="!lihat"><x-ikon name="eye" /></span>
    <span x-show="lihat" x-cloak><x-ikon name="eye-off" /></span>
  </button>
</div>
