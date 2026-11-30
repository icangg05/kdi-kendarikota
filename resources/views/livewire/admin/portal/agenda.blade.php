@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Agenda" keterangan="Kegiatan Pemerintah Kota Kendari untuk kartu Agenda di beranda dan halaman Agenda.">
    <a href="{{ route('admin.agenda.tambah') }}" wire:navigate class="adm-tombol"><x-ikon name="plus" /> Tambah agenda</a>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar agenda">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama, deskripsi, atau lokasi…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="calendar-days" judul="Belum ada agenda" teks="Agenda yang ditambahkan tampil di beranda, lengkap dengan tautan kalender dan peta.">
        <a href="{{ route('admin.agenda.tambah') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon name="plus" /> Tambah agenda</a>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Foto</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama kegiatan</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="deskripsi" :urut="$urut" :arah="$arah">Deskripsi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="lokasi" :urut="$urut" :arah="$arah">Lokasi</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="agenda-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Foto"><img src="{{ \App\Support\Gambar::kecil($a->gambar, 160, 'agenda') }}" alt="" class="adm-gambar-kecil" loading="lazy"></td>
                <td data-label="Nama kegiatan" class="lebar"><strong class="ringkas">{{ $a->nama }}</strong></td>
                <td data-label="Deskripsi" class="lebar"><span class="ringkas">{{ $a->deskripsiTeks() }}</span></td>
                <td data-label="Tanggal" style="white-space: nowrap">{{ $a->tanggal?->translatedFormat('d M Y') }}</td>
                <td data-label="Lokasi">{{ $a->lokasi }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.agenda.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></a>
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

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="agenda" />
</div>
