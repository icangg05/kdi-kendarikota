<div class="adm-tumpuk">
  <x-admin.kepala :judul="$dataId ? 'Ubah agenda' : 'Tambah agenda'" :kembali="route('admin.agenda')" label-kembali="Agenda" />

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Nama kegiatan" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="Nama kegiatan">
        </x-admin.isian>
        <x-admin.isian label="Deskripsi" galat="deskripsi" wajib
          bantuan="Tampil ringkas di kartu agenda; isi lengkapnya dibuka lewat tombol Detail di beranda dan halaman Agenda.">
          <x-admin.editor model="deskripsi" placeholder="Jelaskan kegiatan: tujuan, peserta, susunan acara, atau hal lain yang perlu diketahui warga…" />
        </x-admin.isian>
      </div>
    </section>

    <aside class="adm-tumpuk">
      <section class="adm-kartu">
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Tanggal" untuk="tanggal" wajib>
            <input id="tanggal" type="date" class="adm-masukan" wire:model="tanggal">
          </x-admin.isian>
          <x-admin.isian label="Lokasi" untuk="lokasi" :maks="$maksLokasi" wajib>
            <input id="lokasi" type="text" class="adm-masukan" wire:model="lokasi" maxlength="{{ $maksLokasi }}" aria-describedby="lokasi-hitung" placeholder="mis. Aula Balai Kota">
          </x-admin.isian>
          <x-admin.isian label="Foto kegiatan" untuk="gambarBaru" opsional
            bantuan="Foto atau poster kegiatan, lanskap (mendatar) tampak paling baik. Tanpa foto, halaman Agenda memakai gambar bawaan.">
            <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" :path="$gambar" hapus="kosongkanGambar" :dihapus="$kosongkanGambar" />
          </x-admin.isian>
        </div>
        <div class="adm-kartu__kaki">
          <div class="adm-kaki-aksi">
            <a href="{{ route('admin.agenda') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
            <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
          </div>
        </div>
      </section>
    </aside>
  </form>
</div>
