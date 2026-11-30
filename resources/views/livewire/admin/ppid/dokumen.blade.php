@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala :judul="$info['judul']" :keterangan="$info['ket'] . ($akunOpd ? ' Hanya dokumen OPD Anda yang tampil di sini.' : '')">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah dokumen</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar dokumen">
    <x-admin.alat :reset="$adaFilter" :placeholder="$akunOpd ? 'Cari nama dokumen…' : 'Cari nama dokumen atau OPD…'" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" :ikon="$info['ikon']" judul="Belum ada dokumen" teks="Dokumen yang diunggah langsung tampil di halaman PPID portal.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah dokumen</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--ppid">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Nama dokumen</x-admin.urut></th>
              @unless ($akunOpd)
                <th scope="col">OPD</th>
              @endunless
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal publikasi</x-admin.urut></th>
              <th scope="col" class="angka">Dilihat / diunduh</th>
              <th scope="col">Dokumen</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="dokumen-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nama dokumen" class="lebar kolom-utama"><strong class="ringkas">{{ $a->judul }}</strong></td>
                @unless ($akunOpd)
                  <td data-label="OPD" class="lebar kolom-sub"><span class="ringkas">{{ $a->user?->name ?? '–' }}</span></td>
                @endunless
                <td data-label="Tanggal publikasi" class="kolom-meta" style="white-space: nowrap">{{ $a->tanggal_publish ? \Illuminate\Support\Carbon::parse($a->tanggal_publish)->translatedFormat('j M Y') : '' }}</td>
                <td data-label="Dilihat / diunduh" class="angka kolom-meta" style="white-space: nowrap">{{ number_format((int) $a->total_lihat, 0, ',', '.') }} / {{ number_format((int) $a->total_unduh, 0, ',', '.') }}</td>
                <td data-label="Dokumen" class="kolom-kanan">
                  @if ($a->lampiran)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($a->lampiran) }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="file-text" /> Lihat</a>
                  @else
                    <x-admin.lencana>Belum ada</x-admin.lencana>
                  @endif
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
    <x-admin.modal :judul="($ubahId ? 'Ubah ' : 'Tambah ') . mb_strtolower($info['judul'])">
      <form id="form-dokumen" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama dokumen" untuk="judulDokumen" wajib class="penuh">
          <input id="judulDokumen" type="text" class="adm-masukan" wire:model="judulDokumen" placeholder="Nama dokumen">
        </x-admin.isian>
        <x-admin.isian label="Tanggal publikasi" untuk="tanggal_publish" wajib>
          <input id="tanggal_publish" type="date" class="adm-masukan" wire:model="tanggal_publish">
        </x-admin.isian>
        <x-admin.isian label="OPD" untuk="users_id" :opsional="! $akunOpd">
          @if ($akunOpd)
            <input type="text" class="adm-masukan" value="{{ auth()->user()->name }}" readonly>
          @else
            <x-admin.pilih-cari id="users_id" label="OPD" :opsi="$daftarOpd" :nilai="$users_id" semua="Tanpa OPD (PPID Kota)" cari="Cari OPD…" wire:model="users_id" />
          @endif
        </x-admin.isian>
        <x-admin.isian label="Dokumen" untuk="berkasBaru" opsional class="penuh">
          <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$lampiran" terima=".pdf"
            :bantuan="'Hanya PDF, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.'" />
        </x-admin.isian>
        <x-admin.isian label="Jumlah dilihat" untuk="total_lihat">
          <input id="total_lihat" type="number" min="0" class="adm-masukan" wire:model="total_lihat">
        </x-admin.isian>
        <x-admin.isian label="Jumlah diunduh" untuk="total_unduh">
          <input id="total_unduh" type="number" min="0" class="adm-masukan" wire:model="total_unduh">
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-dokumen" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="dokumen" catatan="beserta berkasnya" />
</div>
