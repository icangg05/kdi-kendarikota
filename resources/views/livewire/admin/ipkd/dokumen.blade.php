@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Dokumen IPKD" keterangan="Dokumen pelaporan IPKD Pemerintah Kota Kendari per tahun, tampil di halaman IPKD portal PPID.">
    <a href="{{ route('ppid-ipkd') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon name="external-link" /> Lihat di portal</a>
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah dokumen</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar dokumen IPKD">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau tahun…" :terpilih="count($terpilih)">
      <x-admin.pilih-cari id="saring-tahun" label="Tahun pelaporan" :opsi="collect($daftarTahun)->mapWithKeys(fn ($t) => [$t => 'Tahun ' . $t])->all()" semua="Semua tahun"
        :nilai="$saringTahun" cari="Cari tahun…" wire:model.live="saringTahun" />
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="files" judul="Belum ada dokumen IPKD" teks="Unggah dokumen pelaporan beserta tahun dan tanggal pengesahannya.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah dokumen</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--ppid">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">No</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul dokumen</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="tahun" :urut="$urut" :arah="$arah">Tahun</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="publish" :urut="$urut" :arah="$arah">Dipublikasikan</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="disahkan" :urut="$urut" :arah="$arah">Disahkan</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="ipkd-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Judul dokumen" class="lebar kolom-utama"><strong class="ringkas">{{ $a->judul }}</strong></td>
                <td data-label="Tahun" class="kolom-kanan"><x-admin.lencana jenis="info">{{ $a->tahun_pelaporan }}</x-admin.lencana></td>
                <td data-label="Dipublikasikan" class="kolom-meta" style="white-space: nowrap">{{ $a->tgl_publish ? \Illuminate\Support\Carbon::parse($a->tgl_publish)->translatedFormat('j M Y') : '–' }}</td>
                <td data-label="Disahkan" class="kolom-meta" style="white-space: nowrap">{{ $a->tgl_disahkan ? \Illuminate\Support\Carbon::parse($a->tgl_disahkan)->translatedFormat('j M Y') : '–' }}</td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    @if ($a->lampiran)
                      <a href="{{ route('download-ipkd', $a->kodeSamaran()) }}"><x-ikon name="download" /><span class="adm-aksi__teks">Unduh</span></a>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah dokumen IPKD' : 'Tambah dokumen IPKD'">
      <form id="form-ipkd" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Judul dokumen" untuk="judulDokumen" wajib class="penuh">
          <input id="judulDokumen" type="text" class="adm-masukan" wire:model="judulDokumen" placeholder="Judul dokumen IPKD">
        </x-admin.isian>
        <x-admin.isian label="Tahun pelaporan" untuk="tahun_pelaporan" wajib>
          <input id="tahun_pelaporan" type="text" class="adm-masukan" wire:model="tahun_pelaporan" inputmode="numeric" maxlength="4" placeholder="{{ date('Y') }}">
        </x-admin.isian>
        <div></div>
        <x-admin.isian label="Tanggal publikasi" untuk="tgl_publish" opsional>
          <input id="tgl_publish" type="date" class="adm-masukan" wire:model="tgl_publish">
        </x-admin.isian>
        <x-admin.isian label="Tanggal disahkan" untuk="tgl_disahkan" opsional>
          <input id="tgl_disahkan" type="date" class="adm-masukan" wire:model="tgl_disahkan">
        </x-admin.isian>
        <x-admin.isian label="Lampiran dokumen" untuk="berkasBaru" opsional class="penuh">
          <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$lampiran" terima=".pdf,.jpg,.jpeg,.png,.webp,.zip,.rar"
            :bantuan="'PDF, gambar, ZIP, atau RAR, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.'" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-ipkd" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="dokumen IPKD" catatan="beserta lampirannya" />
</div>
