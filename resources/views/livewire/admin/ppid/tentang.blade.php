<div class="adm-tumpuk">
  <x-admin.kepala judul="Tentang PPID" keterangan="Halaman profil PPID Kota Kendari di portal. Halamannya tetap; pilih salah satu untuk mengubah isi dan dokumennya." />

  <section class="adm-kartu" aria-label="Daftar halaman">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama menu atau isi…" :bolehHapus="false" />
    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="library" judul="Belum ada halaman" />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen">
          <thead>
            <tr>
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Nama menu</th>
              <th scope="col">Isi</th>
              <th scope="col">Dokumen</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="tentang-{{ $a->id }}">
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nama menu" class="kolom-utama"><strong>{{ $a->label }}</strong></td>
                <td data-label="Isi" class="lebar kolom-sub"><span class="ringkas">{{ \Illuminate\Support\Str::of(html_entity_decode(strip_tags((string) $a->konten)))->squish()->words(25) }}</span></td>
                <td data-label="Dokumen" class="kolom-berkas">
                  @if ($a->lampiran)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($a->lampiran) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="file-text" /> Lihat</a>
                  @endif
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('ppid.tentang.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah isi</span></a>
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
