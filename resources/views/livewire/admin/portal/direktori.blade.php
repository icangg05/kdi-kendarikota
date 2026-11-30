<div class="adm-tumpuk">
  <x-admin.kepala judul="Direktori" keterangan="Kelompok lokasi layanan (kesehatan, pendidikan, wisata, …) untuk menu Direktori di portal. Urutan di sini menjadi urutan menu; seret ikon ⠿ untuk mengatur." />

  <section class="adm-kartu" aria-label="Daftar direktori">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama atau deskripsi…" :boleh-hapus="false" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="map-pinned" judul="Belum ada direktori" teks="Kategori direktori belum tersedia." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--direktori">
          <thead>
            <tr>
              @if ($bisaGeser)
                <th class="kolom-geser" scope="col"><span class="adm-sr">Geser</span></th>
              @endif
              <th scope="col"><x-admin.urut kolom="urutan" :urut="$urut" :arah="$arah">Urutan</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="deskripsi" :urut="$urut" :arah="$arah">Deskripsi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="jumlah" :urut="$urut" :arah="$arah">Lokasi</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody @if ($bisaGeser) wire:sort="geser" @endif>
            @foreach ($data as $a)
              <tr wire:key="direktori-{{ $a->id }}" @if ($bisaGeser) wire:sort:item="{{ $a->id }}" @endif>
                @if ($bisaGeser)
                  <td class="kolom-geser">
                    <button type="button" class="adm-geser" wire:sort:handle aria-label="Seret untuk memindah urutan {{ $a->nama }}" title="Seret untuk memindah urutan"><x-ikon name="grip-vertical" /></button>
                  </td>
                @endif
                <td data-label="Urutan" class="kolom-urutan"><span class="adm-urutan">{{ $a->urutan }}</span></td>
                <td data-label="Nama" class="kolom-nama"><a href="{{ route('admin.direktori.ubah', $a->id) }}" wire:navigate style="color: inherit; text-decoration: none"><strong>{{ $a->nama }}</strong></a></td>
                <td data-label="Deskripsi" class="lebar"><span class="ringkas">{{ $a->deskripsi }}</span></td>
                <td data-label="Lokasi" class="kolom-jumlah"><x-admin.lencana :jenis="$a->lokasi_count ? 'sukses' : null">{{ $a->lokasi_count }} lokasi</x-admin.lencana></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.direktori.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Kelola lokasi</span></a>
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
</div>
