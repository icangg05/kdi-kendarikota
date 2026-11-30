@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala :judul="$namaKategori ?: 'Kategori OPD'" keterangan="Ubah nama kategori, lalu kelola OPD di dalamnya beserta dokumen SOTK-nya." :kembali="route('admin.opd')" label-kembali="Perangkat daerah" />

  <form class="adm-kartu" wire:submit="simpanKategori" style="max-width: 46rem">
    <div class="adm-kartu__isi">
      <x-admin.isian label="Nama kategori" untuk="namaKategori" wajib>
        <input id="namaKategori" type="text" class="adm-masukan" wire:model="namaKategori">
      </x-admin.isian>
    </div>
    <div class="adm-kartu__kaki">
      <span class="adm-bantuan">Nama ini tampil sebagai judul kelompok di halaman Perangkat Daerah.</span>
      <button type="submit" class="adm-tombol adm-tombol--sekunder" wire:loading.attr="disabled" wire:target="simpanKategori"><x-ikon name="save" /> Simpan nama</button>
    </div>
  </form>

  <section class="adm-kartu" aria-labelledby="judul-daftar-opd">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-daftar-opd">OPD di kategori ini <small>{{ $data->total() }} OPD</small></h2>
      <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah OPD</button>
    </div>
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama OPD…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="building" judul="Belum ada OPD di kategori ini" teks="Tambahkan OPD beserta dokumen PDF-nya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah OPD</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama OPD</x-admin.urut></th>
              <th scope="col">Dokumen</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              @php($berkas = collect((array) $a->files)->filter()->first())
              <tr wire:key="opd-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nama OPD" class="lebar"><strong>{{ $a->nama }}</strong></td>
                <td data-label="Dokumen">
                  @if ($berkas)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($berkas) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="file-text" /> Lihat PDF</a>
                  @else
                    <x-admin.lencana>Tidak ada</x-admin.lencana>
                  @endif
                </td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah OPD' : 'Tambah OPD'">
      <form id="form-opd" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Nama OPD" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="mis. Dinas Komunikasi dan Informatika">
        </x-admin.isian>
        <x-admin.isian label="Kategori OPD" untuk="kategori_opd_id" wajib bantuan="Pindahkan OPD ke kategori lain bila perlu.">
          <x-admin.pilih-cari id="kategori_opd_id" label="Kategori OPD" :opsi="$daftarKategori" :nilai="$kategori_opd_id" kosong="Pilih kategori…" cari="Cari kategori…" wire:model="kategori_opd_id" />
        </x-admin.isian>
        <x-admin.isian label="Dokumen" untuk="berkasBaru" opsional>
          <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$berkas" terima=".pdf" hapus="kosongkanBerkas" :dihapus="$kosongkanBerkas"
            :bantuan="'Hanya PDF, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.'" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-opd" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="OPD" catatan="beserta dokumennya" />
</div>
