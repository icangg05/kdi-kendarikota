@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Popup beranda" keterangan="Gambar informasi yang muncul saat pengunjung membuka beranda, lalu tidak muncul lagi selama {{ \App\Models\Popup::JEDA_MENIT }} menit di tab yang sama. Hanya satu popup aktif; mengaktifkan satu menonaktifkan yang lain.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah popup</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar popup">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau tautan…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="app-window" judul="Belum ada popup" teks="Unggah poster atau gambar informasi, beri tautan bila perlu, lalu aktifkan.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah popup</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--gambar">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Gambar</th>
              <th scope="col">Judul &amp; tautan</th>
              <th scope="col">Aktif</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="popup-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td class="kolom-gambar" data-label="Gambar"><img src="{{ \App\Support\Gambar::kecil($a->gambar, 300, 'sampul') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--potret" loading="lazy"></td>
                <td data-label="Judul & tautan" class="lebar">
                  <strong class="ringkas">{{ $a->judul }}</strong>
                  @if (filled($a->tautan))
                    <small><a href="{{ $a->tautan }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($a->tautan, 60) }}</a></small>
                  @else
                    <small>Tanpa tautan</small>
                  @endif
                </td>
                <td data-label="Aktif">
                  <x-admin.sakelar-aksi :nyala="$a->aktif" aksi="alihAktif({{ $a->id }})" :label="'Aktif di beranda: ' . $a->judul" />
                </td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah popup' : 'Tambah popup'">
      <form id="form-popup" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Judul" untuk="judul" maks="150" wajib bantuan="Ringkasan isi gambar. Dibacakan pembaca layar sebagai pengganti gambar, tidak tampil di layar.">
          <input id="judul" aria-describedby="judul-hitung" type="text" class="adm-masukan" wire:model="judul" maxlength="150" placeholder="Mis. Porprov XV Sultra 2026, 6–12 Desember, Kota Kendari tuan rumah">
        </x-admin.isian>
        <x-admin.isian label="Gambar" untuk="gambarBaru" :wajib="blank($gambar)">
          <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" bentuk="potret" :path="$gambar"
            :bantuan="'Poster tegak (mis. 1080 × 1350) atau gambar lanskap. JPG, PNG, atau WebP, paling besar ' . \App\Support\BatasUnggah::gambarMb() . ' MB; disimpan sebagai WebP terkompres.'" />
        </x-admin.isian>
        <x-admin.isian label="Tautan" untuk="tautan" opsional bantuan="Tujuan saat gambar diklik. Alamat di situs ini cukup diawali / (mis. /porprov2026); situs lain pakai https:// dan dibuka di tab baru.">
          <input id="tautan" type="text" class="adm-masukan" wire:model="tautan" maxlength="500" placeholder="/porprov2026 atau https://…">
        </x-admin.isian>
        <x-admin.isian galat="aktif">
          <x-admin.sakelar model="aktif" label="Aktif di beranda" bantuan="Popup aktif lain otomatis dinonaktifkan." />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-popup" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="popup" />
</div>
