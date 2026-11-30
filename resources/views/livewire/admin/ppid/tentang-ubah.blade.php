<div class="adm-tumpuk">
  <x-admin.kepala :judul="$label ?: 'Tentang PPID'" keterangan="Isi halaman ini tampil di menu Profil PPID portal." :kembali="route('ppid.tentang')" label-kembali="Tentang PPID" />

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Nama menu" untuk="label" wajib>
          <input id="label" type="text" class="adm-masukan" wire:model="label">
        </x-admin.isian>
        <x-admin.isian label="Isi konten" galat="konten" wajib>
          <x-admin.editor model="konten" gambar placeholder="Tulis isi halaman…" />
        </x-admin.isian>
      </div>
    </section>
    <aside class="adm-kartu">
      <div class="adm-kartu__isi">
        <x-admin.isian label="Dokumen" untuk="berkasBaru" opsional>
          <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$lampiran" terima=".pdf" hapus="kosongkanBerkas" :dihapus="$kosongkanBerkas"
            :bantuan="'Hanya PDF, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.'" />
        </x-admin.isian>
      </div>
      <div class="adm-kartu__kaki">
        <div class="adm-kaki-aksi">
        <a href="{{ route('ppid.tentang') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </div>
      </div>
    </aside>
  </form>
</div>
