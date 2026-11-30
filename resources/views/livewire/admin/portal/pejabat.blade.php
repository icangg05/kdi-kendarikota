@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Wali kota & pejabat" keterangan="Profil pimpinan dan pejabat pemerintah untuk halaman Profil. Urutannya mengikuti Daftar jabatan.">
    <a href="{{ route('admin.pejabat.tambah') }}" wire:navigate class="adm-tombol"><x-ikon name="plus" /> Tambah pejabat</a>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar pejabat">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama atau jabatan…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="users" judul="Belum ada pejabat" teks="Tambahkan wali kota, wakil, dan pejabat beserta foto dan jabatannya.">
        <a href="{{ route('admin.pejabat.tambah') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon name="plus" /> Tambah pejabat</a>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Foto</th>
              <th scope="col">Nama lengkap</th>
              <th scope="col">Jabatan</th>
              <th scope="col">Perangkat daerah</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="pejabat-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Foto"><img src="{{ \App\Support\Gambar::kecil($a->foto, 160, 'pejabat') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--bulat" loading="lazy"></td>
                <td data-label="Nama lengkap"><strong>{{ $a->nama }}</strong>@if ($a->tahun_periode)<small>Periode {{ $a->tahun_periode }}</small>@endif</td>
                <td data-label="Jabatan">@if ($a->jabatan)<x-admin.lencana jenis="info">{{ $a->jabatan->nama }}</x-admin.lencana>@endif</td>
                <td data-label="Perangkat daerah" class="lebar">@if ($a->opd)<span class="ringkas">{{ $a->opd->nama }}</span>@else<small>Tidak dipilih</small>@endif</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.pejabat.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></a>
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

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="pejabat" catatan="beserta fotonya" />
</div>
