@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Pesan masuk" :keterangan="'Pesan warga dari form kontak di beranda. ' . ($belumDibaca ? $belumDibaca . ' pesan belum dibaca.' : 'Semua pesan sudah dibaca.') . ' Balas lewat email pengirim.'" />

  <section class="adm-kartu" aria-label="Daftar pesan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama, email, subjek, atau isi pesan…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="inbox" judul="Belum ada pesan" teks="Pesan dari form kontak di dasar beranda akan muncul di sini." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th scope="col">Pengirim</th>
              <th scope="col">Subjek & pesan</th>
              <th scope="col">Diterima</th>
              <th scope="col">Status</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="pesan-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->subjek" />
                <td data-label="Pengirim" class="kolom-utama">
                  @if ($a->dibaca_pada)
                    {{ $a->nama }}
                  @else
                    <strong>{{ $a->nama }}</strong>
                  @endif
                  <small>{{ $a->email }}</small>
                </td>
                <td data-label="Subjek & pesan" class="lebar">
                  @if ($a->dibaca_pada)
                    <span class="ringkas">{{ $a->subjek }}</span>
                  @else
                    <strong class="ringkas">{{ $a->subjek }}</strong>
                  @endif
                  <small class="ringkas">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($a->pesan), 120) }}</small>
                </td>
                <td data-label="Diterima" class="kolom-tanggal" style="white-space: nowrap" title="{{ $a->created_at->timezone(\App\Support\Waktu::TZ)->translatedFormat('l, j F Y H.i') }} WITA">
                  {{ $a->created_at->timezone(\App\Support\Waktu::TZ)->translatedFormat('j M Y, H.i') }}
                </td>
                <td data-label="Status" class="kolom-berkas">
                  @if ($a->dibaca_pada)
                    <x-admin.lencana>Dibaca</x-admin.lencana>
                  @else
                    <x-admin.lencana jenis="info">Baru</x-admin.lencana>
                  @endif
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="baca({{ $a->id }})"><x-ikon name="mail" /><span class="adm-aksi__teks">Baca</span></button>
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

  @if ($dibuka)
    @php($balas = 'mailto:' . $dibuka->email . '?subject=' . rawurlencode('Re: ' . $dibuka->subjek))
    <x-admin.modal :judul="$dibuka->subjek" tutup="tutupBaca">
      <dl class="adm-form adm-form--dua">
        <div>
          <dt class="adm-label">Pengirim</dt>
          <dd>{{ $dibuka->nama }}</dd>
        </div>
        <div>
          <dt class="adm-label">Diterima</dt>
          <dd>{{ $dibuka->created_at->timezone(\App\Support\Waktu::TZ)->translatedFormat('l, j F Y H.i') }} WITA</dd>
        </div>
        <div>
          <dt class="adm-label">Email</dt>
          <dd><a href="{{ $balas }}">{{ $dibuka->email }}</a></dd>
        </div>
        <div>
          <dt class="adm-label">Telepon</dt>
          <dd>{{ $dibuka->telepon ?: '–' }}</dd>
        </div>
        <div class="penuh">
          <dt class="adm-label">Pesan</dt>
          <dd style="white-space: pre-line; line-height: 1.6">{{ $dibuka->pesan }}</dd>
        </div>
      </dl>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--hantu" wire:click="tandaiBelumDibaca({{ $dibuka->id }})"><x-ikon name="eye-off" /> Tandai belum dibaca</button>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupBaca">Tutup</button>
        <a href="{{ $balas }}" class="adm-tombol"><x-ikon name="mail" /> Balas lewat email</a>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="pesan" />
</div>
