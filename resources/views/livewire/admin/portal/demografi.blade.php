@php($f = fn ($n, $d = 0) => \App\Support\Demografi::angka($n, $d))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Demografi" keterangan="Luas wilayah untuk peta di beranda dan halaman Profil › Demografi. Cukup perbarui luas bila ada perubahan resmi (mis. dari Kota Kendari Dalam Angka); luas kelurahan diubah lewat tombol Kelurahan." />

  <section class="adm-kartu" aria-labelledby="judul-sumber-demografi">
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul" id="judul-sumber-demografi">Sumber data <small>Tampil di bawah peta.</small></h2>
    </div>
    <form class="adm-kartu__isi adm-form" wire:submit="simpanSumber">
      <x-admin.isian label="Sumber data luas wilayah" untuk="sumber" maks="255" wajib>
        <input id="sumber" aria-describedby="sumber-hitung" type="text" class="adm-masukan" wire:model="sumber" maxlength="255" placeholder="Kantor Pertanahan Kota Kendari (ATR/BPN), dalam Kota Kendari Dalam Angka 2025 (BPS)">
      </x-admin.isian>
      <div>
        <button type="submit" class="adm-tombol adm-tombol--kecil" wire:loading.attr="disabled" wire:target="simpanSumber"><x-ikon name="save" /> Simpan sumber</button>
      </div>
    </form>
  </section>

  <section class="adm-kartu" aria-label="Daftar kecamatan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari kecamatan…" :terpilih="0" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="map" judul="Kecamatan tidak ditemukan" teks="Coba kata pencarian lain." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--statistik adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <th scope="col">Kecamatan</th>
              <th scope="col" class="angka">Luas (km²)</th>
              <th scope="col" class="angka">Porsi luas kota</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="kecamatan-{{ $a->id }}">
                <td data-label="Kecamatan" class="lebar">
                  <strong>{{ $a->nama }}</strong>
                  <small>{{ $a->kode }} · {{ $a->kelurahan_count }} kelurahan{{ $a->ibukota ? ' · ibu kota ' . $a->ibukota : '' }}</small>
                </td>
                <td data-label="Luas (km²)" class="angka">{{ $f($a->luas_km2, 2) }}</td>
                <td data-label="Porsi luas kota" class="angka">{{ $totalLuas > 0 && $a->luas_km2 ? $f($a->luas_km2 / $totalLuas * 100, 1) . '%' : '–' }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $a->id }})"><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah luas</span></button>
                    <a href="{{ route('admin.demografi.kelurahan', $a->id) }}" wire:navigate><x-ikon name="map-pinned" /><span class="adm-aksi__teks">Kelurahan</span></a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <th scope="row">Kota Kendari</th>
              <td data-label="Luas (km²)" class="angka"><strong>{{ $f($totalLuas, 2) }}</strong></td>
              <td data-label="Porsi luas kota" class="angka">100%</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif

    <x-admin.paginasi :data="$data" />
  </section>

  @if ($formTerbuka)
    <x-admin.modal :judul="'Luas Kecamatan ' . $namaUbah">
      <form id="form-kecamatan" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Luas (km²)" untuk="luas_km2" opsional bantuan="Desimal dengan titik, mis. 23.63.">
          <input id="luas_km2" type="number" min="0" step="0.01" class="adm-masukan" wire:model="luas_km2" style="max-width: 14rem">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-kecamatan" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif
</div>
