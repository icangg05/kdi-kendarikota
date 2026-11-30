<div class="adm-tumpuk">
  <x-admin.kepala :judul="$judul" keterangan="Isi halaman ini tampil di menu Profil portal." :kembali="route('admin.halaman')" label-kembali="Sejarah & visi misi" />

  <form class="adm-kartu" wire:submit="simpan">
    <div class="adm-kartu__isi">
      <x-admin.isian label="Isi konten" galat="isi">
        <x-admin.editor model="isi" placeholder="Tulis isi halaman…" />
      </x-admin.isian>
    </div>
    <div class="adm-kartu__kaki">
      <div class="adm-kaki-aksi">
        <a href="{{ route('admin.halaman') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan perubahan</button>
      </div>
    </div>
  </form>
</div>
