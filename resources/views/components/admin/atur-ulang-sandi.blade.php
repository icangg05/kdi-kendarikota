{{-- Konfirmasi atur ulang kata sandi (trait App\Livewire\Admin\Concerns\AturUlangSandi). Tampil bila $akun terisi. --}}
@props(['akun' => null, 'sandi' => \App\Livewire\Admin\Portal\AkunAdmin::SANDI_BAWAAN])
@if ($akun)
  <div class="adm-modal" role="alertdialog" aria-modal="true" aria-labelledby="judul-atur-ulang" x-data="modalAdmin('batalAturUlang')" wire:keydown.escape.window="batalAturUlang">
    <div class="adm-modal__kotak adm-modal__kotak--sempit" x-on:click.outside="$wire.batalAturUlang()">
      <div class="adm-konfirmasi adm-konfirmasi--info">
        <span class="adm-konfirmasi__ikon"><x-ikon name="key-round" /></span>
        <h2 id="judul-atur-ulang">Atur ulang kata sandi?</h2>
        <p>Kata sandi <strong>{{ $akun->name }}</strong> diganti menjadi <strong>{{ $sandi }}</strong>, dan sesi “Ingat saya” di perangkatnya berakhir. Sampaikan kata sandi ini ke pemilik akun dan minta ia menggantinya.</p>
      </div>
      <div class="adm-modal__kaki">
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="batalAturUlang">Batal</button>
        <button type="button" class="adm-tombol" wire:click="aturUlang" wire:loading.attr="disabled"><x-ikon name="key-round" /> Ya, atur ulang</button>
      </div>
    </div>
  </div>
@endif
