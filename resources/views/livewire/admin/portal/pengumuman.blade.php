@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Pengumuman" keterangan="Pengumuman resmi Pemkot yang tampil di beranda dan halaman Pengumuman.">
    <a href="{{ route('admin.pengumuman.tambah') }}" wire:navigate class="adm-tombol"><x-ikon name="plus" /> Buat pengumuman</a>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar pengumuman">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul, deskripsi, atau sumber…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="megaphone" judul="Belum ada pengumuman" teks="Pengumuman yang dibuat di sini langsung tampil di beranda portal.">
        <a href="{{ route('admin.pengumuman.tambah') }}" wire:navigate class="adm-tombol adm-tombol--kecil"><x-ikon name="plus" /> Buat pengumuman</a>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Gambar</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col">Deskripsi</th>
              <th scope="col"><x-admin.urut kolom="sumber" :urut="$urut" :arah="$arah">Sumber</x-admin.urut></th>
              <th scope="col">Berkas</th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $p)
              <tr wire:key="pengumuman-{{ $p->id }}" @class(['terpilih' => in_array((string) $p->id, $pilih, true)])>
                <x-admin.pilih :id="$p->id" :label="$p->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Gambar"><img src="{{ \App\Support\Gambar::kecil($p->gambar, 160, 'pengumuman') }}" alt="" class="adm-gambar-kecil" loading="lazy"></td>
                <td data-label="Judul" class="lebar"><strong class="ringkas">{{ $p->judul }}</strong></td>
                <td data-label="Deskripsi" class="lebar">@if (filled($ringkas = $p->deskripsiTeks()))<span class="ringkas">{{ $ringkas }}</span>@else<small>Belum diisi</small>@endif</td>
                <td data-label="Sumber" style="white-space: nowrap">{{ $p->sumber }}</td>
                <td data-label="Berkas">
                  @if ($p->link)
                    <a href="{{ $p->link }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="external-link" /> Lihat</a>
                  @endif
                </td>
                <td data-label="Tanggal" style="white-space: nowrap">{{ $p->tanggal?->translatedFormat('j M Y, H.i') }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <a href="{{ route('admin.pengumuman.ubah', $p->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></a>
                    <button type="button" class="bahaya" wire:click="konfirmasiHapus({{ $p->id }})"><x-ikon name="trash-2" /><span class="adm-aksi__teks">Hapus</span></button>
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

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="pengumuman" />
</div>
