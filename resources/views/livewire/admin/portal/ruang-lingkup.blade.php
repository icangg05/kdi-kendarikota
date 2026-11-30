<div class="adm-tumpuk">
  <x-admin.kepala judul="Ruang lingkup" keterangan="Isi halaman Profil › Ruang Lingkup. Gambar bisa disisipkan langsung di isi.">
    <a href="{{ url('/profil/ruang-lingkup') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat halaman</a>
  </x-admin.kepala>

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Judul" untuk="judul" wajib>
          <input id="judul" type="text" class="adm-masukan" wire:model="judul">
        </x-admin.isian>
        <x-admin.isian label="Isi konten" galat="konten" wajib>
          <x-admin.editor model="konten" gambar placeholder="Tulis isi ruang lingkup…" />
        </x-admin.isian>
      </div>
    </section>

    <aside class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Tanggal publikasi" untuk="tanggal_publish" wajib>
          <input id="tanggal_publish" type="date" class="adm-masukan" wire:model="tanggal_publish">
        </x-admin.isian>
        <x-admin.isian label="Sampul" untuk="sampulBaru" opsional>
          <x-admin.unggah-gambar model="sampulBaru" :berkas="$sampulBaru" :path="$sampul" bentuk="utuh"
            hapus="kosongkanSampul" :dihapus="$kosongkanSampul" />
        </x-admin.isian>
      </div>
      <div class="adm-kartu__kaki">
        <span class="adm-bantuan">Tersimpan langsung ke portal.</span>
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,sampulBaru"><x-ikon name="save" /> Simpan</button>
      </div>
    </aside>
  </form>
</div>
