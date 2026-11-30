@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Akun OPD" keterangan="Akun perangkat daerah untuk masuk ke {{ url('/admin-ppid') }} dan mengunggah dokumen informasi publiknya sendiri.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="user-plus" /> Buat akun OPD</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar akun OPD">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama OPD atau email…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="building" judul="Belum ada akun OPD" teks="Buat akun agar OPD bisa mengunggah dokumen informasi publiknya sendiri.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="user-plus" /> Buat akun OPD</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--akun adm-tabel--opd">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama OPD</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="email" :urut="$urut" :arah="$arah">Email</x-admin.urut></th>
              <th scope="col" class="angka">Dokumen</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="opd-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->name" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nama OPD" class="kolom-utama"><strong>{{ $a->name }}</strong></td>
                <td data-label="Email" class="kolom-email">{{ $a->email }}</td>
                <td data-label="Dokumen" class="angka kolom-dokumen">
                  @if ($n = (int) ($jumlahDokumen[$a->id] ?? 0))
                    <button type="button" class="adm-lencana adm-lencana--info adm-lencana--tombol" wire:click="lihatDokumen({{ $a->id }})"
                      aria-label="Lihat {{ $n }} dokumen {{ $a->name }}"><x-ikon name="files" /> {{ $n }} dokumen</button>
                  @else
                    <x-admin.lencana>Belum ada</x-admin.lencana>
                  @endif
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $a->id }})"><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></button>
                    <button type="button" wire:click="konfirmasiAturUlang({{ $a->id }})" title="Atur ulang sandi"><x-ikon name="key-round" /><span class="adm-aksi__teks">Atur ulang sandi</span></button>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah akun OPD' : 'Buat akun OPD'">
      <form id="form-akun" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama OPD" untuk="name" wajib class="penuh">
          <input id="name" type="text" class="adm-masukan" wire:model="name" placeholder="mis. DINAS KESEHATAN" autocomplete="off">
        </x-admin.isian>
        <x-admin.isian label="Email" untuk="email" wajib bantuan="Dipakai untuk masuk ke panel PPID.">
          <input id="email" type="email" class="adm-masukan" wire:model="email" autocomplete="off">
        </x-admin.isian>
        <x-admin.isian label="Kata sandi" untuk="password" :wajib="! $ubahId" :bantuan="$ubahId ? 'Kosongkan bila kata sandi tidak diganti.' : 'Minimal 6 karakter.'">
          <x-admin.sandi id="password" wire:model="password" autocomplete="new-password" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-akun" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  @if ($lihat)
    @php($jumlahLihat = $dokumenLihat->total())
    <x-admin.modal :judul="$lihat->name" :keterangan="$jumlahLihat . ' dokumen diunggah OPD ini, terbaru dulu. Pilih dokumen untuk membuka berkasnya di tab baru.'" tutup="tutupDokumen">
      @if ($jumlahLihat === 0)
        <p class="adm-bantuan">OPD ini belum mengunggah dokumen.</p>
      @else
        <ul class="adm-daftar-berkas">
          @foreach ($dokumenLihat as $d)
            @php($keterangan = collect([\App\Support\Ppid::KATEGORI[$d->kategori]['label'] ?? null, $d->tanggal_publish ? \Illuminate\Support\Carbon::parse($d->tanggal_publish)->translatedFormat('j M Y') : null])->filter()->join(' · '))
            <li wire:key="berkas-{{ $d->id }}">
              @if ($d->lampiran)
                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($d->lampiran) }}" target="_blank" rel="noopener" class="adm-daftar-berkas__baris">
                  <span class="adm-daftar-berkas__ikon"><x-ikon name="file-text" /></span>
                  <span class="adm-daftar-berkas__teks"><strong>{{ $d->judul }}</strong><small>{{ $keterangan }}</small></span>
                  <x-ikon name="external-link" />
                </a>
              @else
                <div class="adm-daftar-berkas__baris adm-daftar-berkas__baris--kosong">
                  <span class="adm-daftar-berkas__ikon"><x-ikon name="file-text" /></span>
                  <span class="adm-daftar-berkas__teks"><strong>{{ $d->judul }}</strong><small>{{ $keterangan }}</small></span>
                  <x-admin.lencana>Tanpa berkas</x-admin.lencana>
                </div>
              @endif
            </li>
          @endforeach
        </ul>
        <x-admin.paginasi :data="$dokumenLihat" :perHalaman="false" :halaman="\App\Livewire\Admin\Ppid\AkunOpd::HALAMAN_DOKUMEN" />
      @endif
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupDokumen">Tutup</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.atur-ulang-sandi :akun="$aturUlangData" :sandi="\App\Livewire\Admin\Ppid\AkunOpd::SANDI_BAWAAN" />

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="akun OPD" catatan="dan OPD itu tidak bisa masuk lagi" />
</div>
