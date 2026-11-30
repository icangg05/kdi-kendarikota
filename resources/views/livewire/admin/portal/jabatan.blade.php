@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Daftar jabatan" keterangan="Jabatan pejabat pemerintah. Urutan di sini menjadi urutan pejabat di halaman publik.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah jabatan</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar jabatan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama jabatan…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="briefcase" judul="Belum ada jabatan" teks="Tambahkan jabatan dari yang paling tinggi; urutannya bisa diubah kapan saja.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah jabatan</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">Urutan</th>
              <th scope="col">Nama jabatan</th>
              <th scope="col">Pejabat</th>
              @if (trim($cari) === '')
                <th scope="col"><span class="adm-sr">Ubah urutan</span></th>
              @endif
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              @php($ke = $data->firstItem() + $loop->index)
              <tr wire:key="jabatan-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nama" />
                <td class="kolom-no">{{ $ke }}</td>
                <td data-label="Nama jabatan"><strong>{{ $a->nama }}</strong></td>
                <td data-label="Pejabat">
                  @if ($a->pejabat_count)
                    <button type="button" class="adm-lencana adm-lencana--info adm-lencana--tombol" wire:click="lihatPejabat({{ $a->id }})"
                      aria-label="Lihat {{ $a->pejabat_count }} pejabat berjabatan {{ $a->nama }}"><x-ikon name="users" /> {{ $a->pejabat_count }} pejabat</button>
                  @else
                    <x-admin.lencana>Belum dipakai</x-admin.lencana>
                  @endif
                </td>
                @if (trim($cari) === '')
                  <td data-label="Urutan" style="width: 1%; white-space: nowrap">
                    <button type="button" class="adm-tombol-ikon adm-tombol-ikon--kecil" wire:click="pindah({{ $a->id }}, -1)" @disabled($ke === 1) aria-label="Naikkan {{ $a->nama }}" title="Naikkan"><x-ikon name="arrow-up" /></button>
                    <button type="button" class="adm-tombol-ikon adm-tombol-ikon--kecil" wire:click="pindah({{ $a->id }}, 1)" @disabled($ke === $jumlah) aria-label="Turunkan {{ $a->nama }}" title="Turunkan"><x-ikon name="arrow-down" /></button>
                  </td>
                @endif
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
    <x-admin.modal :judul="$ubahId ? 'Ubah jabatan' : 'Tambah jabatan'" ukuran="sempit">
      <form id="form-jabatan" class="adm-form" wire:submit="simpan">
        <x-admin.isian label="Nama jabatan" untuk="nama" wajib>
          <input id="nama" type="text" class="adm-masukan" wire:model="nama" placeholder="mis. Sekretaris Daerah">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-jabatan" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  @if ($lihat)
    <x-admin.modal :judul="$lihat->nama" :keterangan="$lihat->pejabat->count() . ' pejabat memakai jabatan ini. Pilih nama untuk membuka halaman ubahnya.'" ukuran="sempit" tutup="tutupPejabat">
      @if ($lihat->pejabat->isEmpty())
        <p class="adm-bantuan">Belum ada pejabat dengan jabatan ini.</p>
      @else
        <ul class="adm-daftar-orang">
          @foreach ($lihat->pejabat as $p)
            <li wire:key="lihat-{{ $p->id }}">
              <a href="{{ route('admin.pejabat.ubah', ['id' => $p->id, 'dari' => 'jabatan']) }}" wire:navigate>
                <img src="{{ \App\Support\Gambar::kecil($p->foto, 160, 'pejabat') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--bulat" loading="lazy">
                <span>
                  <strong>{{ $p->nama }}</strong>
                  @if ($p->tahun_periode || $p->opd)
                    <small>{{ collect([$p->tahun_periode ? 'Periode ' . $p->tahun_periode : null, $p->opd?->nama])->filter()->join(' · ') }}</small>
                  @endif
                </span>
                <x-ikon name="chevron-right" />
              </a>
            </li>
          @endforeach
        </ul>
      @endif
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupPejabat">Tutup</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="jabatan" />
</div>
