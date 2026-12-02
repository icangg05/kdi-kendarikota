@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Video YouTube" keterangan="Video kanal YouTube Kendari Kota masuk otomatis tiap {{ intdiv(\App\Support\KanalYoutube::JEDA_MENIT, 60) }} jam. Ambil dari YouTube menarik {{ \App\Support\KanalYoutube::JUMLAH }} video terbaru sekarang juga, termasuk yang pernah dihapus. Beranda menampilkan {{ $maks }} video terbaru.">
    <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="ambilDariKanal" wire:loading.attr="disabled" wire:target="ambilDariKanal">
      <x-ikon name="refresh-ccw" wire:loading.remove wire:target="ambilDariKanal" />
      <x-ikon name="loader2" class="adm-putar" wire:loading wire:target="ambilDariKanal" />
      Ambil dari YouTube
    </button>
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah video</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar video">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau ID video…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="youtube" judul="Belum ada video" teks="Video dari kanal YouTube Kendari Kota masuk otomatis, atau tempel tautan video YouTube; judul, tanggal, dan deskripsinya terisi sendiri.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah video</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--video">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col">Pratinjau</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal unggah</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="youtube-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judulTampil()" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Pratinjau" class="kolom-video">
                  <a href="https://www.youtube.com/watch?v={{ $a->link }}" target="_blank" rel="noopener" aria-label="Tonton {{ $a->judulTampil() }} di YouTube">
                    <img src="https://i.ytimg.com/vi/{{ $a->link }}/mqdefault.jpg" alt="" class="adm-gambar-kecil adm-gambar-kecil--video" loading="lazy">
                  </a>
                </td>
                <td data-label="Judul" class="lebar">
                  @if (filled($a->judul))
                    <strong class="ringkas">{{ $a->judul }}</strong>
                  @else
                    <span style="color: var(--samar)">Belum berjudul</span>
                  @endif
                  <small>ID {{ $a->link }}</small>
                </td>
                <td data-label="Tanggal unggah" class="kolom-tanggal">
                  <span class="kolom-tanggal__isi">
                    @if ($a->tanggal)
                      <span style="white-space: nowrap">{{ $a->tanggal->translatedFormat('j M Y') }}</span>
                    @else
                      <small>Belum diisi</small>
                    @endif
                    @if (in_array($a->id, $idBeranda, true))
                      <x-admin.lencana jenis="sukses" title="Termasuk {{ $maks }} video terbaru yang tampil di beranda">Beranda</x-admin.lencana>
                    @endif
                  </span>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah video' : 'Tambah video'">
      <form id="form-youtube" class="adm-form" wire:submit="simpan">
        {{-- Pratinjau langsung dari tautan/ID yang diketik (pratinjauYoutube di admin.js): ketahuan valid atau tidak. --}}
        {{-- Begitu videonya dipastikan ada, judul/tanggal/deskripsi diisi dari YouTube (isiDariYoutube; ketikan admin tidak ditimpa). --}}
        <div class="adm-form" x-data="pratinjauYoutube($wire.link)" x-on:input="if ($event.target.id === 'link') nilai = $event.target.value"
          x-effect="status === 'ada' && $wire.isiDariYoutube(id)">
          <x-admin.isian label="Video YouTube" untuk="link" wajib bantuan="Tempel tautan YouTube atau ID videonya; yang disimpan ID video.">
            <input id="link" type="text" class="adm-masukan" wire:model="link" placeholder="https://www.youtube.com/watch?v=… atau ID video" autocomplete="off">
          </x-admin.isian>

          <div class="adm-video-pratinjau" x-show="status !== 'kosong'" x-cloak>
            <div class="adm-video-pratinjau__layar" x-show="['memeriksa', 'ada', 'tidak-ada'].includes(status)">
              <template x-if="status === 'ada' && putar">
                <iframe :src="pemutar" title="Pratinjau video YouTube" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
              </template>
              <template x-if="!(status === 'ada' && putar)">
                <div class="adm-video-pratinjau__sampul">
                  <img :src="sampul" alt="" x-show="status !== 'memeriksa'">
                  <button type="button" class="adm-video-pratinjau__putar" x-show="status === 'ada'" x-on:click="putar = true" aria-label="Putar pratinjau video">
                    <x-ikon name="play" />
                  </button>
                </div>
              </template>
            </div>
            <p class="adm-video-pratinjau__status" role="status" aria-live="polite" :data-status="status">
              <span x-show="status === 'memeriksa'"><x-ikon name="loader2" class="adm-putar" /> Memeriksa video…</span>
              <span x-show="status === 'ada'"><x-ikon name="circle-check" /> Video ditemukan (ID <code x-text="id"></code>). Putar untuk memastikan isinya.</span>
              <span wire:loading.flex wire:target="isiDariYoutube" style="color: var(--redup)"><x-ikon name="loader2" class="adm-putar" /> Mengambil judul, tanggal, dan deskripsi dari YouTube…</span>
              <span x-show="status === 'tidak-ada'"><x-ikon name="circle-x" /> Video tidak ditemukan. Periksa kembali tautan atau ID-nya.</span>
              <span x-show="status === 'format'"><x-ikon name="circle-alert" /> Belum dikenali sebagai tautan atau ID video YouTube (ID terdiri dari 11 karakter).</span>
              <span x-show="status === 'gagal'"><x-ikon name="triangle-alert" /> Pratinjau tidak bisa dimuat. Periksa koneksi internet.</span>
            </p>
          </div>
        </div>
        <x-admin.isian label="Judul video" untuk="judul" opsional bantuan="Terisi otomatis dari YouTube setelah video dikenali; boleh diubah.">
          <input id="judul" type="text" class="adm-masukan" wire:model="judul" placeholder="Judul yang tampil di beranda dan halaman Video Kegiatan">
        </x-admin.isian>
        <x-admin.isian label="Tanggal unggah" untuk="tanggal" opsional bantuan="Terisi otomatis dari YouTube setelah video dikenali; boleh diubah. Menentukan urutan: video terbaru tampil di beranda.">
          <input id="tanggal" type="date" class="adm-masukan" wire:model="tanggal" style="max-width: 14rem">
        </x-admin.isian>
        <x-admin.isian label="Deskripsi" untuk="deskripsi" maks="5000" opsional bantuan="Tampil ringkas di kartu video. Terisi otomatis dari YouTube setelah video dikenali; boleh diubah.">
          <textarea id="deskripsi" aria-describedby="deskripsi-hitung" class="adm-teks" rows="4" wire:model="deskripsi" maxlength="5000" placeholder="Ringkasan isi video"></textarea>
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-youtube" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,isiDariYoutube"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="video" />
</div>
