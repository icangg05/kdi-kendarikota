@use('App\Models\LaporanKeuangan', 'Laporan')
{{-- Blok @php (bukan @php(...) satu baris): file ini juga memakai blok @php … @endphp, dan Blade salah membaca campurannya. --}}
@php
  $pilih = array_map('strval', $terpilih);
@endphp
<div class="adm-tumpuk">
  <x-admin.kepala judul="Laporan Keuangan" keterangan="Laporan keuangan per tahun anggaran yang tampil di menu Laporan Keuangan portal. Berkas diambil dari dokumen IPKD atau diunggah sendiri.">
    <a href="{{ route('laporan-keuangan') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat di portal</a>
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah laporan</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar laporan keuangan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul, tahun, atau keterangan…" :terpilih="count($terpilih)">
      <x-admin.pilih-cari id="saring-tahun" label="Tahun anggaran" :opsi="$daftarTahun->mapWithKeys(fn ($t) => [$t => 'TA ' . $t])->all()" semua="Semua tahun"
        :nilai="$saringTahun" cari="Cari tahun…" wire:model.live="saringTahun" />
      <x-admin.pilih-cari id="saring-jenis" label="Jenis laporan" :opsi="Laporan::JENIS_RINGKAS" semua="Semua jenis"
        :nilai="$saringJenis" cari="Cari jenis…" wire:model.live="saringJenis" />
      <x-admin.pilih-cari id="saring-sumber" label="Sumber berkas" :opsi="\App\Livewire\Admin\Ipkd\LaporanKeuangan::SUMBER" semua="Semua sumber"
        :nilai="$saringSumber" cari="Cari sumber…" wire:model.live="saringSumber" />
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="files" judul="Belum ada laporan keuangan" teks="Ambil dari dokumen IPKD yang sudah diunggah, atau unggah berkas laporan sendiri.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah laporan</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--ppid">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">No</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="tahun" :urut="$urut" :arah="$arah">Tahun</x-admin.urut></th>
              <th scope="col">Sumber berkas</th>
              <th scope="col"><x-admin.urut kolom="disahkan" :urut="$urut" :arah="$arah">Disahkan</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="diunduh" :urut="$urut" :arah="$arah">Diunduh</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              @php
                $ada = $a->berkasAda();
                $berkas = $a->berkas();
                $urlBerkas = $ada ? (str_starts_with($berkas, 'http') ? $berkas : \Illuminate\Support\Facades\Storage::disk('public')->url($berkas)) : null;
              @endphp
              <tr wire:key="lk-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Judul" class="lebar kolom-utama">
                  <strong class="ringkas">{{ $a->judul }}</strong>
                  <small>{{ $a->labelJenisRingkas() }}@if ($a->keterangan) · {{ $a->keterangan }}@endif</small>
                </td>
                <td data-label="Tahun" class="kolom-kanan"><x-admin.lencana jenis="info">TA {{ $a->tahun_anggaran }}</x-admin.lencana></td>
                <td data-label="Sumber" class="kolom-meta">
                  @if (! $ada)
                    <x-admin.lencana jenis="bahaya">Berkas belum tersedia</x-admin.lencana>
                  @elseif ($a->dokumen_ipkd_id)
                    <x-admin.lencana jenis="sukses">Dokumen IPKD {{ $a->ipkd?->tahun_pelaporan }}</x-admin.lencana>
                  @else
                    <x-admin.lencana>Unggahan</x-admin.lencana>
                  @endif
                </td>
                <td data-label="Disahkan" class="kolom-meta" style="white-space: nowrap">{{ $a->tgl_disahkan?->translatedFormat('j M Y') ?? '–' }}</td>
                <td data-label="Diunduh" class="kolom-meta">{{ number_format((int) $a->total_unduh, 0, ',', '.') }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    @if ($urlBerkas)
                      <a href="{{ $urlBerkas }}" target="_blank" rel="noopener"><x-ikon name="eye" /><span class="adm-aksi__teks">Berkas</span></a>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah laporan keuangan' : 'Tambah laporan keuangan'">
      <form id="form-laporan-keuangan" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Sumber berkas" untuk="sumber" wajib class="penuh">
          <div class="adm-opsi" role="radiogroup">
            <label><input type="radio" name="sumber" value="ipkd" wire:model.live="sumber"> Ambil dari dokumen IPKD</label>
            <label><input type="radio" name="sumber" value="unggah" wire:model.live="sumber"> Unggah berkas</label>
          </div>
        </x-admin.isian>

        @if ($sumber === 'ipkd')
          {{-- wire:key: kedua blok sumber berganti di posisi yang sama; tanpa kunci, Livewire menambal pilihan dokumen IPKD
               (komponen Alpine pilihCari) menjadi kotak unggah sehingga Alpine-nya rusak dan berkas tidak terunggah. --}}
          <x-admin.isian label="Dokumen IPKD" untuk="dokumenIpkdId" wajib class="penuh" wire:key="sumber-ipkd"
            bantuan="Judul, tahun, dan tanggal diisi dari dokumen ini dan masih bisa diubah. Berkasnya tidak disalin: bila dokumen IPKD diperbarui, laporan ini ikut terbarui. Dokumen yang sudah dipakai laporan lain tidak ditampilkan.">
            @php
              $opsiIpkd = [];
              foreach ($pilihanIpkd as $tahun => $daftar) {
                foreach ($daftar as $d) {
                  $opsiIpkd[$d->id] = ['label' => $d->judul . (blank($d->lampiran) ? ' (belum ada berkas)' : ''), 'keterangan' => "Pelaporan {$tahun}"];
                }
              }
            @endphp
            <x-admin.pilih-cari id="dokumenIpkdId" label="Dokumen IPKD" :opsi="$opsiIpkd" :nilai="$dokumenIpkdId" kosong="Pilih dokumen IPKD…" cari="Cari judul atau tahun…" wire:model.live="dokumenIpkdId" />
            @if ($ipkdTerpilih && filled($ipkdTerpilih->lampiran))
              <a href="{{ route('download-ipkd', $ipkdTerpilih->kodeSamaran()) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="external-link" /> Periksa berkas dokumen IPKD ini</a>
            @endif
          </x-admin.isian>
        @else
          <x-admin.isian label="Berkas laporan" untuk="berkasBaru" :wajib="! $lampiran" :opsional="(bool) $lampiran" class="penuh" wire:key="sumber-unggah">
            <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$lampiran" terima=".pdf,.jpg,.jpeg,.png,.webp,.zip,.rar"
              :bantuan="'PDF, gambar, ZIP, atau RAR, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.' . ($lampiran ? ' Kosongkan bila berkas tidak diganti.' : '')" />
          </x-admin.isian>
        @endif

        <x-admin.isian label="Jenis laporan" untuk="jenis" wajib>
          <x-admin.pilih-cari id="jenis" label="Jenis laporan" :opsi="Laporan::JENIS" :nilai="$jenis" kosong="Pilih jenis…" cari="Cari jenis…" wire:model="jenis" />
        </x-admin.isian>
        <x-admin.isian label="Tahun anggaran" untuk="tahun_anggaran" wajib>
          <input id="tahun_anggaran" type="text" class="adm-masukan" wire:model="tahun_anggaran" inputmode="numeric" maxlength="4" placeholder="{{ date('Y') }}">
        </x-admin.isian>
        <x-admin.isian label="Judul" untuk="judulLaporan" wajib class="penuh">
          <input id="judulLaporan" type="text" class="adm-masukan" wire:model="judulLaporan" placeholder="mis. Laporan Keuangan Pemerintah Daerah (LKPD)">
        </x-admin.isian>
        <x-admin.isian label="Tanggal disahkan" untuk="tgl_disahkan" opsional>
          <input id="tgl_disahkan" type="date" class="adm-masukan" wire:model="tgl_disahkan">
        </x-admin.isian>
        <x-admin.isian label="Tanggal publikasi" untuk="tgl_publish" opsional>
          <input id="tgl_publish" type="date" class="adm-masukan" wire:model="tgl_publish">
        </x-admin.isian>
        <x-admin.isian label="Keterangan" untuk="keterangan" maks="255" opsional class="penuh" bantuan="Tampil di bawah judul di tabel portal, mis. “Opini Wajar Tanpa Pengecualian (WTP)”.">
          <input id="keterangan" aria-describedby="keterangan-hitung" type="text" class="adm-masukan" wire:model="keterangan" maxlength="255">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-laporan-keuangan" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="laporan keuangan" catatan="berkas unggahan ikut terhapus; dokumen IPKD sumber tidak terpengaruh" />
</div>
