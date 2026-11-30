@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Aplikasi" :keterangan="'Aplikasi layanan Pemkot untuk halaman Aplikasi Layanan dan Akses Cepat beranda. Tampil menurut urutan; ' . $maksBeranda . ' teratas tampil di beranda. Seret ikon ⠿ atau ubah isian urutan untuk mengatur.'">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah aplikasi</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar aplikasi">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama, link, atau deskripsi…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="layout-grid" judul="Belum ada aplikasi" teks="Tambahkan aplikasi layanan beserta tautan dan ikonnya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah aplikasi</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--aplikasi">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              @if ($bisaGeser)
                <th class="kolom-geser" scope="col"><span class="adm-sr">Geser</span></th>
              @endif
              <th scope="col"><x-admin.urut kolom="urutan" :urut="$urut" :arah="$arah">Urutan</x-admin.urut></th>
              <th scope="col">Ikon</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama aplikasi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="link" :urut="$urut" :arah="$arah">Link</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody @if ($bisaGeser) wire:sort="geser" @endif>
            @foreach ($data as $a)
              <tr wire:key="aplikasi-{{ $a->id }}" @if ($bisaGeser) wire:sort:item="{{ $a->id }}" @endif @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                @if ($bisaGeser)
                  <td class="kolom-geser">
                    <button type="button" class="adm-geser" wire:sort:handle aria-label="Seret untuk memindah urutan {{ $a->nama }}" title="Seret untuk memindah urutan"><x-ikon name="grip-vertical" /></button>
                  </td>
                @endif
                <td data-label="Urutan" class="kolom-urutan">
                  <span class="adm-urutan">{{ $a->urutan }}</span>
                  @if ($a->urutan <= $maksBeranda)
                    <x-admin.lencana jenis="sukses" title="Tampil di Akses Cepat beranda">Beranda</x-admin.lencana>
                  @endif
                </td>
                <td data-label="Ikon" class="kolom-ikon"><img src="{{ \App\Support\Gambar::kecil($a->icon, 96, 'aplikasi') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--bulat" style="object-fit: contain; background: #fff" loading="lazy"></td>
                <td data-label="Nama aplikasi" class="lebar">
                  <strong>{{ $a->nama }}</strong>
                  @if ($a->keterangan)<small>{{ $a->keterangan }}</small>@endif
                </td>
                <td data-label="Link" class="kolom-link">
                  <a href="{{ $a->tautan() }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="external-link" /> {{ \Illuminate\Support\Str::limit(preg_replace('~^https?://~', '', $a->link), 34) }}</a>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah aplikasi' : 'Tambah aplikasi'">
      <form id="form-aplikasi" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama aplikasi" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="Nama aplikasi">
        </x-admin.isian>
        <x-admin.isian label="Link aplikasi" untuk="link" wajib>
          <input id="link" type="text" class="adm-masukan" wire:model="link" placeholder="https://…" inputmode="url">
        </x-admin.isian>
        @php($maksKet = \App\Models\Aplikasi::MAKS_KETERANGAN)
        <x-admin.isian label="Deskripsi singkat" untuk="keterangan" :maks="$maksKet" opsional class="penuh"
          bantuan="Tampil di kartu aplikasi (beranda dan halaman Aplikasi Layanan), di bawah nama, ±2 baris.">
          <input id="keterangan" type="text" class="adm-masukan" wire:model="keterangan" maxlength="{{ $maksKet }}" aria-describedby="keterangan-hitung"
            placeholder="Contoh: Layanan Kependudukan dan Catatan Sipil">
        </x-admin.isian>
        <x-admin.isian label="Urutan" untuk="urutan" wajib class="penuh"
          :bantuan="'1 sampai ' . $maksUrutan . '; angka kecil tampil lebih dulu, ' . $maksBeranda . ' teratas tampil di Akses Cepat beranda. Aplikasi lain otomatis menyesuaikan.'">
          <input id="urutan" type="number" min="1" max="{{ $maksUrutan }}" step="1" inputmode="numeric" class="adm-masukan" wire:model="urutan" style="max-width: 8rem">
        </x-admin.isian>
        <x-admin.isian label="Ikon" untuk="gambarBaru" opsional class="penuh">
          <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" bentuk="persegi" :path="$icon"
            :bantuan="'Logo persegi, tampil ±80 piksel. JPG, PNG, atau WebP, paling besar ' . \App\Support\BatasUnggah::gambarMb() . ' MB.'" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-aplikasi" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="aplikasi" />
</div>
