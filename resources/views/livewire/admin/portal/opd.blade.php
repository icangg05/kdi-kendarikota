@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Perangkat daerah" keterangan="Kategori OPD dan daftar OPD di dalamnya untuk halaman Profil › Perangkat Daerah.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah kategori</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar kategori OPD">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari kategori…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="building-2" judul="Belum ada kategori OPD" teks="Buat kategori seperti Dinas, Badan, atau Kecamatan, lalu isi OPD-nya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah kategori</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Kategori</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="jumlah" :urut="$urut" :arah="$arah">Jumlah OPD</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="kategori-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Kategori"><a href="{{ route('admin.opd.ubah', $a->id) }}" wire:navigate style="color: inherit; text-decoration: none"><strong>{{ $a->nama }}</strong></a></td>
                <td data-label="Jumlah OPD"><x-admin.lencana :jenis="$a->opd_count ? 'sukses' : null">{{ $a->opd_count }} OPD</x-admin.lencana></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.opd.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Kelola OPD</span></a>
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
    <x-admin.modal judul="Tambah kategori OPD" ukuran="sempit">
      <form id="form-kategori" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Nama kategori" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="mis. Dinas">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-kategori" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Buat dan isi OPD</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="kategori" catatan="beserta semua OPD di dalamnya" />
</div>
