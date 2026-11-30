<div class="adm-tumpuk">
  <x-admin.kepala judul="Profil saya" keterangan="Nama dan email akun yang sedang masuk. Kata sandi hanya diganti bila diisi." />

  <form class="adm-kartu" wire:submit="simpan" style="max-width: 46rem">
    <div class="adm-kartu__isi">
      <div class="adm-form adm-form--dua">
        <x-admin.isian label="Nama" untuk="name" wajib>
          <input id="name" type="text" class="adm-masukan" wire:model="name" autocomplete="name">
        </x-admin.isian>
        <x-admin.isian label="Email" untuk="email" wajib bantuan="Dipakai untuk masuk ke panel.">
          <input id="email" type="email" class="adm-masukan" wire:model="email" autocomplete="email">
        </x-admin.isian>
        <x-admin.isian label="Kata sandi baru" untuk="password" opsional bantuan="Minimal 8 karakter. Kosongkan bila tidak diganti.">
          <x-admin.sandi id="password" wire:model="password" autocomplete="new-password" />
        </x-admin.isian>
        <x-admin.isian label="Ulangi kata sandi baru" untuk="password_confirmation">
          <x-admin.sandi id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" />
        </x-admin.isian>
      </div>
    </div>
    <div class="adm-kartu__kaki">
      <span class="adm-bantuan">Perubahan email berlaku saat masuk berikutnya.</span>
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled"><x-ikon name="save" /> Simpan profil</button>
    </div>
  </form>
</div>
