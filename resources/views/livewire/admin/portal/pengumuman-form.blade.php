<div class="adm-tumpuk">
  <x-admin.kepala :judul="$dataId ? 'Ubah pengumuman' : 'Buat pengumuman'" :kembali="route('admin.pengumuman')" label-kembali="Pengumuman" />

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Judul" untuk="judul" :maks="$maks" wajib>
          <input id="judul" type="text" class="adm-masukan" wire:model="judul" maxlength="{{ $maks }}" aria-describedby="judul-hitung" placeholder="Judul pengumuman">
        </x-admin.isian>
        <x-admin.isian label="Deskripsi" galat="deskripsi" opsional
          bantuan="Isi lengkapnya dibuka lewat tombol Selengkapnya di beranda dan halaman Pengumuman; kartu menampilkan ringkasannya.">
          <x-admin.editor model="deskripsi" placeholder="Jelaskan pengumuman: pokok informasi, siapa yang dituju, batas waktu, atau cara mendaftar…" />
        </x-admin.isian>
      </div>
    </section>

    <aside class="adm-tumpuk">
      <section class="adm-kartu">
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Tanggal" untuk="tanggal" wajib>
            <input id="tanggal" type="datetime-local" class="adm-masukan" wire:model="tanggal">
          </x-admin.isian>
          <x-admin.isian label="Sumber" untuk="sumber" :maks="$maks" wajib>
            <input id="sumber" type="text" class="adm-masukan" wire:model="sumber" maxlength="{{ $maks }}" aria-describedby="sumber-hitung" placeholder="mis. BPKAD Kota Kendari">
          </x-admin.isian>
          <x-admin.isian label="Link file" untuk="link" wajib bantuan="Alamat dokumen pengumuman, mis. tautan Google Drive atau PDF.">
            <input id="link" type="text" class="adm-masukan" wire:model="link" placeholder="https://…" inputmode="url">
          </x-admin.isian>
          <x-admin.isian label="Gambar pengumuman" untuk="gambarBaru" opsional
            bantuan="Poster atau gambar pengumuman, bisa diperbesar pengunjung. Tanpa gambar, dipakai gambar bawaan.">
            <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" :path="$gambar" hapus="kosongkanGambar" :dihapus="$kosongkanGambar" />
          </x-admin.isian>
        </div>
        <div class="adm-kartu__kaki">
          <div class="adm-kaki-aksi">
            <a href="{{ route('admin.pengumuman') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
            <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
          </div>
        </div>
      </section>
    </aside>
  </form>
</div>
