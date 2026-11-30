@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Kota dalam angka" keterangan="Indikator resmi di seksi “Kota Kendari Dalam Angka” beranda. Perbarui setiap BPS merilis angka baru; periode dan sumber ikut tampil di beranda.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah indikator</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar indikator">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari indikator, periode, atau sumber…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="trending-up" judul="Belum ada indikator" teks="Tambahkan indikator seperti IPM, pertumbuhan ekonomi, atau inflasi. Tanpa indikator, seksinya tidak tampil di beranda.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah indikator</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">Urutan</th>
              <th scope="col">Indikator</th>
              <th scope="col">Nilai</th>
              <th scope="col">Periode</th>
              <th scope="col">Sumber</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="indikator-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->label" />
                <td class="kolom-no">{{ $a->urutan }}</td>
                <td data-label="Indikator" class="lebar"><strong>{{ $a->label }}</strong></td>
                <td data-label="Nilai" style="white-space: nowrap; font-variant-numeric: tabular-nums"><strong>{{ $a->nilai }}</strong>{{ $a->satuan ? ' ' . $a->satuan : '' }}</td>
                <td data-label="Periode" style="white-space: nowrap">{{ $a->periode }}</td>
                <td data-label="Sumber" style="white-space: nowrap">{{ $a->sumber }}</td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah indikator' : 'Tambah indikator'">
      <form id="form-indikator" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama indikator" untuk="label" maks="60" wajib class="penuh">
          <input id="label" aria-describedby="label-hitung" type="text" class="adm-masukan" wire:model="label" maxlength="60" placeholder="Mis. Indeks Pembangunan Manusia">
        </x-admin.isian>
        <x-admin.isian label="Nilai" untuk="nilai" wajib bantuan="Tulis persis seperti tampilannya; koma untuk desimal, mis. 86,36 atau 0,350.">
          <input id="nilai" type="text" inputmode="decimal" class="adm-masukan" wire:model="nilai" maxlength="20" placeholder="86,36">
        </x-admin.isian>
        <x-admin.isian label="Satuan" untuk="satuan" opsional bantuan="Mis. %. Kosongkan untuk indeks atau rasio.">
          <input id="satuan" type="text" class="adm-masukan" wire:model="satuan" maxlength="20" placeholder="%">
        </x-admin.isian>
        <x-admin.isian label="Periode data" untuk="periode" maks="40" wajib bantuan="Tahun atau bulan data, mis. 2025 atau Oktober 2026.">
          <input id="periode" aria-describedby="periode-hitung" type="text" class="adm-masukan" wire:model="periode" maxlength="40" placeholder="2025">
        </x-admin.isian>
        <x-admin.isian label="Urutan" untuk="urutan" wajib :bantuan="'1 sampai ' . $maksUrutan . '; angka kecil tampil lebih dulu. Indikator lain otomatis menyesuaikan.'">
          <input id="urutan" type="number" min="1" max="{{ $maksUrutan }}" step="1" inputmode="numeric" class="adm-masukan" wire:model="urutan">
        </x-admin.isian>
        <x-admin.isian label="Sumber" untuk="sumber" maks="80" wajib class="penuh">
          <input id="sumber" aria-describedby="sumber-hitung" type="text" class="adm-masukan" wire:model="sumber" maxlength="80" placeholder="BPS Kota Kendari">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-indikator" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="indikator" />
</div>
