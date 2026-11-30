@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Peraturan daerah" keterangan="Daftar perda Kota Kendari beserta tautan dokumennya untuk halaman Peraturan Daerah.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah perda</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar peraturan daerah">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nomor atau isi perda…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="scale" judul="Belum ada peraturan daerah" teks="Tambahkan nomor perda, judulnya, dan tautan dokumennya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah perda</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="no_perda" :urut="$urut" :arah="$arah">Nomor</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="tentang" :urut="$urut" :arah="$arah">Tentang</x-admin.urut></th>
              <th scope="col">Dokumen</th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Diunggah</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="perda-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="'Perda ' . $a->no_perda" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nomor" class="kolom-utama" style="white-space: nowrap"><strong>{{ $a->no_perda }}</strong></td>
                <td data-label="Tentang" class="lebar"><span class="ringkas">{{ $a->tentang }}</span></td>
                <td data-label="Dokumen" class="kolom-berkas">
                  @if ($url = \App\Support\Tautan::dokumen($a->link))
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon :name="str_starts_with((string) $a->link, 'dokumen/') ? 'file-text' : 'external-link'" /> Buka</a>
                  @endif
                </td>
                <td data-label="Diunggah" class="kolom-tanggal" style="white-space: nowrap">{{ $a->tanggal ? \Illuminate\Support\Carbon::parse($a->tanggal)->translatedFormat('j M Y, H.i') : '' }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $a->id }})"><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></button>
                    <button type="button" class="bahaya" wire:click="konfirmasiHapus({{ $a->id }})"><x-ikon name="trash-2" /><span class="adm-aksi__teks">Hapus</span></button>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    <x-admin.paginasi :data="$data" />
  </section>

  @if ($formTerbuka)
    <x-admin.modal :judul="$ubahId ? 'Ubah peraturan daerah' : 'Tambah peraturan daerah'">
      <form id="form-perda" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nomor perda" untuk="no_perda" wajib>
          <input id="no_perda" type="text" class="adm-masukan" wire:model="no_perda" placeholder="mis. 5 Tahun 2024">
        </x-admin.isian>
        <x-admin.isian label="Tanggal unggah" untuk="tanggal" wajib>
          <input id="tanggal" type="datetime-local" class="adm-masukan" wire:model="tanggal">
        </x-admin.isian>
        <x-admin.isian label="Tentang" untuk="tentang" wajib class="penuh">
          <textarea id="tentang" class="adm-teks" rows="3" wire:model="tentang" placeholder="Judul atau pokok pengaturan perda"></textarea>
        </x-admin.isian>
        <x-admin.berkas-atau-tautan :sumber="$sumberBerkas" :berkas="$berkasBaru" :sekarang="$berkasSekarang" terima=".pdf" jenis="Naskah perda PDF"
          bantuan-tautan="Alamat naskah perda, mis. PDF di JDIH Kota Kendari." />
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-perda" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="perda" />
</div>
