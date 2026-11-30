<div class="adm-tumpuk">
  <x-admin.kepala :judul="'Keberatan ' . $isian['nomor_registrasi']" keterangan="Perbaiki data pengajuan keberatan bila ada yang keliru." :kembali="route('ppid.keberatan')" label-kembali="Pengajuan keberatan">
    <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="$set('tanyaHapus', true)"><x-ikon name="trash-2" /> Hapus</button>
  </x-admin.kepala>

  <form class="adm-kartu" wire:submit="simpan">
    <div class="adm-kartu__isi">
      <fieldset class="adm-bagian">
        <legend class="adm-bagian__judul">Data pengajuan</legend>
        <div class="adm-form adm-form--dua">
          <x-admin.isian label="Nomor registrasi">
            <input type="text" class="adm-masukan" value="{{ $isian['nomor_registrasi'] }}" readonly>
          </x-admin.isian>
          <x-admin.isian label="Nomor KTP" untuk="nomor_ktp" galat="isian.nomor_ktp" wajib>
            <input id="nomor_ktp" type="text" class="adm-masukan" wire:model="isian.nomor_ktp" inputmode="numeric">
          </x-admin.isian>
          <x-admin.isian label="Status" galat="isian.status" wajib>
            <div class="adm-opsi" role="radiogroup">
              @foreach ($status as $kunci => $s)
                <label><input type="radio" name="status" value="{{ $kunci }}" wire:model="isian.status"> {{ $s['label'] }}</label>
              @endforeach
            </div>
          </x-admin.isian>
          <x-admin.isian label="Tanggal diajukan" untuk="tanggal_diajukan" galat="isian.tanggal_diajukan" wajib>
            <input id="tanggal_diajukan" type="date" class="adm-masukan" wire:model="isian.tanggal_diajukan">
          </x-admin.isian>
          <x-admin.isian label="Catatan" untuk="catatan" galat="isian.catatan" opsional class="penuh">
            <textarea id="catatan" class="adm-teks" rows="2" wire:model="isian.catatan"></textarea>
          </x-admin.isian>
          <x-admin.isian label="Tujuan penggunaan informasi" untuk="tujuan_penggunaan" galat="isian.tujuan_penggunaan" opsional class="penuh">
            <textarea id="tujuan_penggunaan" class="adm-teks" rows="2" wire:model="isian.tujuan_penggunaan"></textarea>
          </x-admin.isian>
          <x-admin.isian label="Kasus posisi" untuk="kasus_posisi" galat="isian.kasus_posisi" wajib class="penuh">
            <textarea id="kasus_posisi" class="adm-teks" rows="3" wire:model="isian.kasus_posisi"></textarea>
          </x-admin.isian>
          <x-admin.isian label="Alasan keberatan" galat="isian.alasan" wajib class="penuh">
            <div class="adm-opsi adm-opsi--tumpuk" role="radiogroup">
              @foreach ($alasan as $a)
                <label><input type="radio" name="alasan" value="{{ $a }}" wire:model="isian.alasan"> {{ $a }}</label>
              @endforeach
            </div>
          </x-admin.isian>
        </div>
      </fieldset>
      <fieldset class="adm-bagian">
        <legend class="adm-bagian__judul">Identitas pemohon</legend>
        <div class="adm-form adm-form--dua">
          <x-admin.isian label="Nama pemohon" untuk="nama_pemohon" galat="isian.nama_pemohon" wajib>
            <input id="nama_pemohon" type="text" class="adm-masukan" wire:model="isian.nama_pemohon">
          </x-admin.isian>
          <x-admin.isian label="Pekerjaan" untuk="pekerjaan" galat="isian.pekerjaan" wajib>
            <input id="pekerjaan" type="text" class="adm-masukan" wire:model="isian.pekerjaan">
          </x-admin.isian>
          <x-admin.isian label="Nomor HP" untuk="no_hp_pemohon" galat="isian.no_hp_pemohon" wajib>
            <input id="no_hp_pemohon" type="tel" class="adm-masukan" wire:model="isian.no_hp_pemohon">
          </x-admin.isian>
          <x-admin.isian label="Alamat" untuk="alamat_pemohon" galat="isian.alamat_pemohon" wajib class="penuh">
            <textarea id="alamat_pemohon" class="adm-teks" rows="2" wire:model="isian.alamat_pemohon"></textarea>
          </x-admin.isian>
        </div>
      </fieldset>
      <fieldset class="adm-bagian">
        <legend class="adm-bagian__judul">Kuasa pemohon <small>Isi bila pengajuan diwakilkan.</small></legend>
        <div class="adm-form adm-form--dua">
          <x-admin.isian label="Nama kuasa" untuk="nama_kuasa_pemohon" galat="isian.nama_kuasa_pemohon" opsional>
            <input id="nama_kuasa_pemohon" type="text" class="adm-masukan" wire:model="isian.nama_kuasa_pemohon">
          </x-admin.isian>
          <x-admin.isian label="Nomor HP kuasa" untuk="no_hp_kuasa_pemohon" galat="isian.no_hp_kuasa_pemohon" opsional>
            <input id="no_hp_kuasa_pemohon" type="tel" class="adm-masukan" wire:model="isian.no_hp_kuasa_pemohon">
          </x-admin.isian>
          <x-admin.isian label="Alamat kuasa" untuk="alamat_kuasa_pemohon" galat="isian.alamat_kuasa_pemohon" opsional class="penuh">
            <textarea id="alamat_kuasa_pemohon" class="adm-teks" rows="2" wire:model="isian.alamat_kuasa_pemohon"></textarea>
          </x-admin.isian>
        </div>
      </fieldset>
    </div>
    <div class="adm-kartu__kaki">
      <div class="adm-kaki-aksi">
        <a href="{{ route('ppid.keberatan') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </div>
    </div>
  </form>

  <x-admin.hapus :nama="$tanyaHapus ? $isian['nomor_registrasi'] . ' (' . $isian['nama_pemohon'] . ')' : null" label="pengajuan keberatan" />
</div>
