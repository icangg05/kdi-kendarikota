@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Infografis" keterangan="Gambar infografis yang tampil di beranda dan bisa diperbesar pengunjung.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah infografis</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar infografis">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="chart-column" judul="Belum ada infografis" teks="Unggah gambar infografis berikut judul dan tanggalnya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah infografis</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--gambar">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Gambar</th>
              <th scope="col"><x-admin.urut kolom="title" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="release" :urut="$urut" :arah="$arah">Tanggal</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="infografis-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->title" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td class="kolom-gambar" data-label="Gambar"><img src="{{ \App\Support\Gambar::kecil($a->img, 300, 'infografis') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--potret" loading="lazy"></td>
                <td data-label="Judul" class="lebar"><strong class="ringkas">{{ $a->title }}</strong></td>
                <td data-label="Tanggal" style="white-space: nowrap">{{ $a->release ? \Illuminate\Support\Carbon::parse($a->release)->translatedFormat('j F Y') : '' }}</td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah infografis' : 'Tambah infografis'">
      <form id="form-infografis" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Judul" untuk="title" wajib>
          <input id="title" type="text" class="adm-masukan" wire:model="title" placeholder="Judul infografis">
        </x-admin.isian>
        <x-admin.isian label="Tanggal" untuk="release" wajib>
          <input id="release" type="datetime-local" class="adm-masukan" wire:model="release" style="max-width: 18rem">
        </x-admin.isian>
        <x-admin.isian label="Gambar" untuk="gambarBaru" :wajib="blank($img)">
          <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" bentuk="potret" :path="$img" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-infografis" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="infografis" />
</div>
