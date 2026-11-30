<div class="adm-tumpuk">
  <x-admin.kepala :judul="$dataId ? 'Ubah pejabat' : 'Tambah pejabat'" :kembali="$kembali" :label-kembali="$labelKembali" />

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi adm-form">
        <div class="adm-form adm-form--dua">
          <x-admin.isian label="Nama lengkap" untuk="nama" wajib class="penuh">
            <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="Nama beserta gelar">
          </x-admin.isian>
          <x-admin.isian label="Jabatan" untuk="jabatan_id" wajib>
            <x-admin.pilih-cari id="jabatan_id" label="Jabatan" :opsi="$daftarJabatan" :nilai="$jabatan_id" kosong="Pilih jabatan" cari="Cari jabatan…" wire:model="jabatan_id" />
          </x-admin.isian>
          <x-admin.isian label="Tahun periode" untuk="tahun_periode" opsional>
            <input id="tahun_periode" type="text" class="adm-masukan" wire:model="tahun_periode" maxlength="20" placeholder="{{ date('Y') }}">
          </x-admin.isian>
          <x-admin.isian label="Perangkat daerah" untuk="opd_id" opsional class="penuh">
            <x-admin.pilih-cari id="opd_id" label="Perangkat daerah" :opsi="$daftarOpd" :nilai="$opd_id" semua="Tidak terkait OPD" cari="Cari perangkat daerah…" wire:model="opd_id" />
          </x-admin.isian>
        </div>
        <x-admin.isian label="Keterangan lain" galat="keterangan" opsional>
          <x-admin.editor model="keterangan" placeholder="Riwayat singkat, pendidikan, atau keterangan lain…" />
        </x-admin.isian>
      </div>
    </section>

    <aside class="adm-tumpuk">
      <section class="adm-kartu">
        <div class="adm-kartu__isi">
          <x-admin.isian label="Foto" untuk="fotoBaru" opsional>
            <x-admin.unggah-gambar model="fotoBaru" :berkas="$fotoBaru" bentuk="potret" :path="$foto"
              hapus="kosongkanFoto" :dihapus="$kosongkanFoto" :bantuan="'Foto potret resmi, tampil paling lebar ±400 piksel. Paling besar ' . \App\Support\BatasUnggah::gambarMb() . ' MB.'" />
          </x-admin.isian>
        </div>
      </section>
      <section class="adm-kartu">
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Facebook" untuk="facebook" opsional>
            <input id="facebook" type="text" class="adm-masukan" wire:model="facebook" placeholder="https://facebook.com/nama">
          </x-admin.isian>
          <x-admin.isian label="Twitter / X" untuk="twitter" opsional>
            <input id="twitter" type="text" class="adm-masukan" wire:model="twitter" placeholder="https://twitter.com/nama">
          </x-admin.isian>
          <x-admin.isian label="Instagram" untuk="instagram" opsional>
            <input id="instagram" type="text" class="adm-masukan" wire:model="instagram" placeholder="https://instagram.com/nama">
          </x-admin.isian>
        </div>
        <div class="adm-kartu__kaki">
          <div class="adm-kaki-aksi">
        <a href="{{ $kembali }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
          <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,fotoBaru"><x-ikon name="save" /> Simpan</button>
      </div>
        </div>
      </section>
    </aside>
  </form>
</div>
