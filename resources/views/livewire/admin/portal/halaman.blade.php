<div class="adm-tumpuk">
  <x-admin.kepala judul="Sejarah & visi misi" keterangan="Isi halaman Profil di portal. Halamannya tetap; pilih salah satu untuk mengubah isinya." />

  <section class="adm-kartu" aria-label="Daftar halaman">
    @if ($data->isEmpty())
      <x-admin.kosong ikon="book-open" judul="Belum ada halaman profil" />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Judul</th>
              <th scope="col">Isi</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="halaman-{{ $a->id }}">
                <td class="kolom-no">{{ $loop->iteration }}</td>
                <td data-label="Judul" style="white-space: nowrap"><strong>{{ $a->judul }}</strong></td>
                <td data-label="Isi" class="lebar"><span class="ringkas">{{ \Illuminate\Support\Str::of(html_entity_decode(strip_tags((string) $a->isi)))->squish()->words(30) }}</span></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.halaman.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah isi</span></a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
</div>
