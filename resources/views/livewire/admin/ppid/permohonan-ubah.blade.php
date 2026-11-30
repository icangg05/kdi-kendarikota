@php($u = \App\Livewire\Admin\Ppid\PermohonanUbah::class)
<div class="adm-tumpuk">
  <x-admin.kepala :judul="'Permohonan ' . $isian['nomor_registrasi']" keterangan="Rincian permohonan dari warga. Perbaiki bila ada data yang keliru; status dan balasan diatur lewat Konfirmasi di daftar."
    :kembali="route('ppid.permohonan')" label-kembali="Permohonan informasi">
    <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="$set('tanyaHapus', true)"><x-ikon name="trash-2" /> Hapus</button>
  </x-admin.kepala>

  <form class="adm-kisi adm-kisi--utama" wire:submit="simpan">
    <section class="adm-kartu">
      <div class="adm-kartu__isi">
        <fieldset class="adm-bagian">
          <legend class="adm-bagian__judul">Identitas pemohon</legend>
          <div class="adm-form adm-form--dua">
            <x-admin.isian label="Nama pemohon" untuk="nama_pemohon" galat="isian.nama_pemohon" wajib>
              <input id="nama_pemohon" type="text" class="adm-masukan" wire:model="isian.nama_pemohon">
            </x-admin.isian>
            <x-admin.isian label="Nomor KTP" untuk="nomor_ktp" galat="isian.nomor_ktp" wajib>
              <input id="nomor_ktp" type="text" class="adm-masukan" wire:model="isian.nomor_ktp" inputmode="numeric">
            </x-admin.isian>
            <x-admin.isian label="Nomor pengesahan (badan hukum)" untuk="nomor_pengesahan" galat="isian.nomor_pengesahan" opsional>
              <input id="nomor_pengesahan" type="text" class="adm-masukan" wire:model="isian.nomor_pengesahan">
            </x-admin.isian>
            <x-admin.isian label="Pekerjaan" untuk="pekerjaan" galat="isian.pekerjaan" wajib>
              <input id="pekerjaan" type="text" class="adm-masukan" wire:model="isian.pekerjaan">
            </x-admin.isian>
            <x-admin.isian label="Alamat" untuk="alamat" galat="isian.alamat" wajib class="penuh">
              <textarea id="alamat" class="adm-teks" rows="2" wire:model="isian.alamat"></textarea>
            </x-admin.isian>
          </div>
        </fieldset>
        <fieldset class="adm-bagian">
          <legend class="adm-bagian__judul">Kontak</legend>
          <div class="adm-form adm-form--dua">
            <x-admin.isian label="Nomor HP" untuk="no_hp" galat="isian.no_hp" wajib>
              <input id="no_hp" type="tel" class="adm-masukan" wire:model="isian.no_hp">
            </x-admin.isian>
            <x-admin.isian label="Email" untuk="email" galat="isian.email" wajib>
              <input id="email" type="email" class="adm-masukan" wire:model="isian.email">
            </x-admin.isian>
          </div>
        </fieldset>
        <fieldset class="adm-bagian">
          <legend class="adm-bagian__judul">Permohonan informasi</legend>
          <div class="adm-form adm-form--dua">
            <x-admin.isian label="Rincian informasi yang dibutuhkan" untuk="rincian_informasi" galat="isian.rincian_informasi" wajib class="penuh">
              <textarea id="rincian_informasi" class="adm-teks" rows="3" wire:model="isian.rincian_informasi"></textarea>
            </x-admin.isian>
            <x-admin.isian label="Tujuan permohonan" untuk="tujuan_permohonan" galat="isian.tujuan_permohonan" wajib class="penuh">
              <textarea id="tujuan_permohonan" class="adm-teks" rows="3" wire:model="isian.tujuan_permohonan"></textarea>
            </x-admin.isian>
            <x-admin.isian label="Cara memperoleh informasi" untuk="cara_memperoleh_informasi" galat="isian.cara_memperoleh_informasi" wajib>
              <x-admin.pilih-cari id="cara_memperoleh_informasi" label="Cara memperoleh informasi" :opsi="array_combine($u::CARA_MEMPEROLEH, $u::CARA_MEMPEROLEH)" :nilai="$isian['cara_memperoleh_informasi']" cari="Cari…" wire:model="isian.cara_memperoleh_informasi" />
            </x-admin.isian>
            <x-admin.isian label="Bentuk salinan" untuk="mendapatkan_salinan" galat="isian.mendapatkan_salinan" wajib>
              <x-admin.pilih-cari id="mendapatkan_salinan" label="Bentuk salinan" :opsi="array_combine($u::SALINAN, $u::SALINAN)" :nilai="$isian['mendapatkan_salinan']" cari="Cari…" wire:model="isian.mendapatkan_salinan" />
            </x-admin.isian>
            <x-admin.isian label="Cara mendapatkan salinan" untuk="cara_mendapatkan_salinan" galat="isian.cara_mendapatkan_salinan" wajib>
              <x-admin.pilih-cari id="cara_mendapatkan_salinan" label="Cara mendapatkan salinan" :opsi="array_combine($u::CARA_SALINAN, $u::CARA_SALINAN)" :nilai="$isian['cara_mendapatkan_salinan']" cari="Cari…" wire:model="isian.cara_mendapatkan_salinan" />
            </x-admin.isian>
            <x-admin.isian label="Tanggal diajukan" untuk="tanggal_diajukan" galat="isian.tanggal_diajukan" wajib>
              <input id="tanggal_diajukan" type="date" class="adm-masukan" wire:model="isian.tanggal_diajukan">
            </x-admin.isian>
          </div>
        </fieldset>
      </div>
    </section>

    <aside class="adm-tumpuk">
      <section class="adm-kartu">
        <div class="adm-kartu__kepala"><h2 class="adm-kartu__judul">Status</h2></div>
        <div class="adm-kartu__isi adm-form">
          <div>
            <x-admin.lencana :jenis="$statusInfo['lencana'] ?? null">{{ $statusInfo['label'] ?? $isian['status'] }}</x-admin.lencana>
          </div>
          @if (filled($isian['catatan']))
            <p style="white-space: pre-line">{{ $isian['catatan'] }}</p>
          @endif
          @if ($lampiran)
            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($lampiran) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="file-text" /> Dokumen balasan</a>
          @endif
          <p class="adm-bantuan">Ubah status dan dokumen balasan lewat tombol Konfirmasi di daftar permohonan.</p>
        </div>
      </section>
      <section class="adm-kartu">
        <div class="adm-kartu__isi">
          <x-admin.isian label="Foto KTP" untuk="fotoBaru" :wajib="blank($foto_ktp)">
            <x-admin.unggah-gambar model="fotoBaru" :berkas="$fotoBaru" :path="$foto_ktp" />
            @if ($foto_ktp && \Illuminate\Support\Facades\Storage::disk('public')->exists($foto_ktp))
              <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto_ktp) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="external-link" /> Buka foto KTP ukuran penuh</a>
            @endif
          </x-admin.isian>
        </div>
        <div class="adm-kartu__kaki">
          <div class="adm-kaki-aksi">
        <a href="{{ route('ppid.permohonan') }}" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>
          <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,fotoBaru"><x-ikon name="save" /> Simpan</button>
      </div>
        </div>
      </section>
    </aside>
  </form>

  <x-admin.hapus :nama="$tanyaHapus ? $isian['nomor_registrasi'] . ' (' . $isian['nama_pemohon'] . ')' : null" label="permohonan" catatan="termasuk foto KTP dan pengajuan keberatan dengan nomor yang sama" />
</div>
