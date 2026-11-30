@php($f = fn ($n, $d = 0) => \App\Support\Demografi::angka($n, $d))
@php($totalLuas = (float) $kec->kelurahan()->sum('luas_km2'))
<div class="adm-tumpuk">
  <x-admin.kepala :judul="'Kelurahan di Kecamatan ' . $kec->nama" keterangan="Luas per kelurahan untuk tabel dan peta di halaman Profil › Demografi.">
    <a href="{{ route('admin.demografi') }}" wire:navigate class="adm-tombol adm-tombol--sekunder"><x-ikon name="arrow-left" /> Semua kecamatan</a>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar kelurahan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari kelurahan…" :terpilih="0" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="map-pinned" judul="Kelurahan tidak ditemukan" teks="Coba kata pencarian lain." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--statistik adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <th scope="col">Kelurahan</th>
              <th scope="col" class="angka">Luas (km²)</th>
              <th scope="col" class="angka">Porsi luas kecamatan</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="kelurahan-{{ $a->id }}">
                <td data-label="Kelurahan" class="lebar"><strong>{{ $a->nama }}</strong><small>{{ $a->kode }}</small></td>
                <td data-label="Luas (km²)" class="angka">{{ $f($a->luas_km2, 2) }}</td>
                <td data-label="Porsi luas kecamatan" class="angka">{{ $totalLuas > 0 && $a->luas_km2 ? $f($a->luas_km2 / $totalLuas * 100, 1) . '%' : '–' }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $a->id }})"><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah luas</span></button>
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
    <x-admin.modal :judul="'Luas Kelurahan ' . $namaUbah">
      <form id="form-kelurahan" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Luas (km²)" untuk="luas_km2" opsional bantuan="Desimal dengan titik, mis. 1.46.">
          <input id="luas_km2" type="number" min="0" step="0.01" class="adm-masukan" wire:model="luas_km2" style="max-width: 14rem">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-kelurahan" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif
</div>
