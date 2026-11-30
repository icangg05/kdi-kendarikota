@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Statistik" keterangan="Tautan data statistik Kota Kendari yang tampil di halaman Statistik.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah data</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar data statistik">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau deskripsi…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="chart-pie" judul="Belum ada data statistik" teks="Tambahkan judul data dan tautan berkasnya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah data</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="deskripsi" :urut="$urut" :arah="$arah">Deskripsi</x-admin.urut></th>
              <th scope="col">Data</th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="statistik-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Judul" class="lebar kolom-utama"><strong class="ringkas">{{ $a->judul }}</strong></td>
                <td data-label="Deskripsi" class="lebar kolom-sub"><span class="ringkas">{{ $a->deskripsi }}</span></td>
                <td data-label="Data" class="kolom-berkas">
                  @if ($url = \App\Support\Tautan::dokumen($a->link))
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon :name="str_starts_with((string) $a->link, 'dokumen/') ? 'file-text' : 'external-link'" /> Buka data</a>
                  @endif
                </td>
                <td data-label="Tanggal" class="kolom-tanggal" style="white-space: nowrap">{{ $a->tanggal ? \Illuminate\Support\Carbon::parse($a->tanggal)->translatedFormat('j M Y, H.i') : '' }}</td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah data statistik' : 'Tambah data statistik'">
      <form id="form-statistik" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Judul" untuk="judul" wajib class="penuh">
          <input id="judul" type="text" class="adm-masukan" wire:model="judul" placeholder="mis. Kota Kendari Dalam Angka 2025">
        </x-admin.isian>
        <x-admin.isian label="Deskripsi" untuk="deskripsi" wajib class="penuh">
          <input id="deskripsi" type="text" class="adm-masukan" wire:model="deskripsi" placeholder="Ringkasan isi data">
        </x-admin.isian>
        <x-admin.isian label="Tanggal" untuk="tanggal" wajib>
          <input id="tanggal" type="datetime-local" class="adm-masukan" wire:model="tanggal">
        </x-admin.isian>
        <x-admin.berkas-atau-tautan :sumber="$sumberBerkas" :berkas="$berkasBaru" :sekarang="$berkasSekarang"
          terima=".pdf,.xls,.xlsx,.csv,.doc,.docx,.zip,.rar" jenis="PDF, Excel, CSV, Word, ZIP, atau RAR"
          bantuan-tautan="Alamat data, mis. tautan BPS, Satu Data, atau Google Drive." />
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-statistik" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="data statistik" />
</div>
