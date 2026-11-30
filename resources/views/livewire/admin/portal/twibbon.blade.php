@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Twibbon" keterangan="Bingkai foto untuk hari besar dan acara kota. {{ $jumlahBeranda }} dari {{ $maks }} slot beranda terpakai; tanpa centang, twibbon tidak tampil di beranda.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah twibbon</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar twibbon">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau deskripsi…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="sparkles" judul="Belum ada twibbon" teks="Unggah bingkai PNG transparan beserta judul dan slogannya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah twibbon</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Bingkai</th>
              <th scope="col"><x-admin.urut kolom="title" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="deskripsi" :urut="$urut" :arah="$arah">Deskripsi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="beranda" :urut="$urut" :arah="$arah">Di beranda</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              @php($terkunci = ! $a->tampil_beranda && $jumlahBeranda >= $maks)
              <tr wire:key="twibbon-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->title" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Bingkai"><img src="{{ \App\Support\Gambar::kecil($a->img, 300, 'twibbon') }}" alt="" class="adm-gambar-kecil adm-gambar-kecil--persegi" loading="lazy"></td>
                <td data-label="Judul"><strong>{{ $a->title }}</strong>@if ($a->slogan)<small>{{ $a->slogan }}</small>@endif</td>
                <td data-label="Deskripsi" class="lebar"><span class="ringkas">{{ \Illuminate\Support\Str::of(strip_tags((string) $a->deskripsi))->squish() }}</span></td>
                <td data-label="Di beranda">
                  <x-admin.sakelar-aksi :nyala="$a->tampil_beranda" aksi="alihBeranda({{ $a->id }})" :label="'Tampilkan ' . $a->title . ' di beranda'" :terkunci="$terkunci"
                    :judul="$terkunci ? 'Sudah ' . $maks . ' twibbon di beranda; matikan salah satu dulu.' : null" />
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    @if ($hd = $a->urlBingkaiHd())
                      <a href="{{ $hd }}" target="_blank" rel="noopener" aria-label="Lihat versi HD {{ $a->title }} (tab baru)"><x-ikon name="external-link" /><span class="adm-aksi__teks">Lihat HD</span></a>
                    @endif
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
    <x-admin.modal :judul="$ubahId ? 'Ubah twibbon' : 'Tambah twibbon'" ukuran="lebar">
      <form id="form-twibbon" class="adm-kisi adm-kisi--utama" wire:submit="simpan">
        <div class="adm-form">
          <x-admin.isian label="Judul" untuk="title" wajib>
            <input id="title" type="text" class="adm-masukan" wire:model="title" placeholder="Judul">
          </x-admin.isian>
          <x-admin.isian label="Slogan" untuk="slogan" wajib>
            <input id="slogan" type="text" class="adm-masukan" wire:model="slogan" placeholder="Slogan">
          </x-admin.isian>
          <x-admin.isian label="Deskripsi" galat="deskripsi" wajib>
            <x-admin.editor model="deskripsi" placeholder="Ajakan dan tagar twibbon…" wire:key="editor-twibbon-{{ $ubahId ?? 'baru' }}" />
          </x-admin.isian>
        </div>
        <div class="adm-form">
          <x-admin.isian label="Bingkai twibbon" untuk="gambarBaru" :wajib="blank($img)">
            <x-admin.unggah-gambar model="gambarBaru" :berkas="$gambarBaru" bentuk="persegi" :path="$img"
              :bantuan="'PNG persegi dengan bagian tengah transparan, paling besar ' . \App\Support\BatasUnggah::gambarMb() . ' MB. Disimpan dua versi: asli (HD) untuk membuat twibbon, terkompres untuk tampilan.'" />
          </x-admin.isian>
          <x-admin.sakelar model="tampil_beranda" label="Tampil di beranda" :bantuan="'Maksimal ' . $maks . ' twibbon; tanpa centang, twibbon tidak tampil di beranda. Matikan setelah hari besar atau acaranya lewat.'" />
        </div>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-twibbon" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,gambarBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="twibbon" />
</div>
