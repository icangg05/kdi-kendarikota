@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala :judul="$namaDirektori ?: 'Direktori'" keterangan="Ubah nama direktori, lalu kelola lokasinya: alamat, kontak, titik peta, dan foto." :kembali="route('admin.direktori')" label-kembali="Direktori">
    <a href="{{ url('/direktori/' . $slug) }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat di portal</a>
  </x-admin.kepala>

  <form class="adm-kartu" wire:submit="simpanDirektori">
    <div class="adm-kartu__isi adm-form adm-form--dua">
      <x-admin.isian label="Nama" untuk="namaDirektori" wajib>
        <input id="namaDirektori" type="text" class="adm-masukan" wire:model="namaDirektori">
      </x-admin.isian>
      <x-admin.isian label="Deskripsi" untuk="deskripsiDirektori" opsional>
        <input id="deskripsiDirektori" type="text" class="adm-masukan" wire:model="deskripsiDirektori">
      </x-admin.isian>
    </div>
    <div class="adm-kartu__kaki">
      <span class="adm-bantuan">Nama ini menjadi judul halaman direktori di portal.</span>
      <button type="submit" class="adm-tombol adm-tombol--sekunder" wire:loading.attr="disabled" wire:target="simpanDirektori"><x-ikon name="save" /> Simpan direktori</button>
    </div>
  </form>

  <section class="adm-kartu" aria-labelledby="judul-lokasi">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-lokasi">Lokasi <small>{{ $data->total() }} lokasi di direktori ini</small></h2>
      <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah lokasi</button>
    </div>
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama atau alamat…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="map-pin" judul="Belum ada lokasi" teks="Tambahkan lokasi lengkap dengan alamat dan titik koordinat untuk peta.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah lokasi</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--lokasi">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Foto</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-admin.urut></th>
              <th scope="col">Alamat</th>
              <th scope="col">Kontak</th>
              <th scope="col">Titik peta</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="lokasi-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Foto" class="kolom-foto"><img src="{{ \App\Support\Gambar::kecil($a->gambar, 160, 'lokasi') }}" alt="" class="adm-gambar-kecil" loading="lazy"></td>
                <td data-label="Nama" class="kolom-nama"><strong>{{ $a->nama }}</strong></td>
                <td data-label="Alamat" class="lebar"><span class="ringkas">{{ $a->alamat }}</span></td>
                <td data-label="Kontak" class="kolom-kontak">{{ $a->telp }}</td>
                {{-- Satu baris tanpa spasi supaya sel tanpa titik peta benar-benar kosong (disembunyikan di ponsel). --}}
                <td data-label="Titik peta" class="kolom-peta">@if ($a->latitude && $a->longitude)<a href="https://www.google.com/maps?q={{ urlencode($a->latitude . ',' . $a->longitude) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="map-pin" /> {{ \Illuminate\Support\Str::limit($a->latitude, 9, '') }}, {{ \Illuminate\Support\Str::limit($a->longitude, 10, '') }}</a>@endif</td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah lokasi' : 'Tambah lokasi'">
      <form id="form-lokasi" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama lokasi" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="Nama lokasi">
        </x-admin.isian>
        <x-admin.isian label="Direktori" untuk="direktori_id" wajib>
          <x-admin.pilih-cari id="direktori_id" label="Direktori" :opsi="$daftarDirektori" :nilai="$direktori_id" kosong="Pilih direktori…" cari="Cari direktori…" wire:model="direktori_id" />
        </x-admin.isian>
        <x-admin.isian label="Alamat" untuk="alamat" wajib class="penuh">
          <textarea id="alamat" class="adm-teks" rows="3" wire:model="alamat" placeholder="Alamat lengkap"></textarea>
        </x-admin.isian>
        <x-admin.isian label="Nomor kontak" untuk="telp" opsional>
          <input id="telp" type="tel" class="adm-masukan" wire:model="telp" maxlength="20" placeholder="(0401) …">
        </x-admin.isian>
        <div></div>
        <x-admin.isian label="Latitude" untuk="latitude" wajib bantuan="Klik kanan titik di Google Maps, lalu salin angka pertama.">
          <input id="latitude" type="text" class="adm-masukan" wire:model="latitude" inputmode="decimal" placeholder="-3.9985">
        </x-admin.isian>
        <x-admin.isian label="Longitude" untuk="longitude" wajib bantuan="Angka kedua dari koordinat yang sama.">
          <input id="longitude" type="text" class="adm-masukan" wire:model="longitude" inputmode="decimal" placeholder="122.5129">
        </x-admin.isian>
        <x-admin.isian label="Foto lokasi" untuk="gambarBaru" opsional class="penuh" bantuan="Tampil di kartu direktori dan sebagai latar halaman detail. Foto lanskap tampak paling baik.">
          <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" :path="$gambar"
            hapus="kosongkanGambar" :dihapus="$kosongkanGambar" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-lokasi" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="lokasi" />
</div>
