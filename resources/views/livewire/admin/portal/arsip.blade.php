@php($pilih = array_map('strval', $terpilih))
<div class="adm-tumpuk">
  <x-admin.kepala judul="Arsip" keterangan="Dokumen resmi (PDF, ZIP, atau RAR) yang bisa diunduh warga di halaman Arsip.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Unggah arsip</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar arsip">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari judul atau sumber…" :terpilih="count($terpilih)" />

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="archive" judul="Belum ada arsip" teks="Unggah dokumen pertama; warga bisa mengunduhnya dari halaman Arsip.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Unggah arsip</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--dokumen">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="judul" :urut="$urut" :arah="$arah">Judul</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="sumber" :urut="$urut" :arah="$arah">Sumber</x-admin.urut></th>
              <th scope="col">Berkas</th>
              <th scope="col"><x-admin.urut kolom="release" :urut="$urut" :arah="$arah">Rilis</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              @php($url = \App\Support\Tautan::dokumen($a->link))
              <tr wire:key="arsip-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->judul" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Judul" class="lebar kolom-utama"><strong class="ringkas">{{ $a->judul }}</strong></td>
                <td data-label="Sumber" class="kolom-sub" style="white-space: nowrap">{{ $a->sumber }}</td>
                <td data-label="Berkas" class="kolom-berkas">
                  @if ($url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="adm-tautan-berkas"><x-ikon name="file-text" /> Lihat</a>
                  @endif
                </td>
                <td data-label="Rilis" class="kolom-tanggal" style="white-space: nowrap">{{ $a->release ? \Illuminate\Support\Carbon::parse($a->release)->translatedFormat('j M Y, H.i') : '' }}</td>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah arsip' : 'Unggah arsip'">
      <form id="form-arsip" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Judul arsip" untuk="judul" wajib class="penuh">
          <input id="judul" type="text" class="adm-masukan" wire:model="judul" placeholder="Judul arsip">
        </x-admin.isian>
        <x-admin.isian label="Sumber" untuk="sumber" wajib class="penuh">
          <input id="sumber" type="text" class="adm-masukan" wire:model="sumber" placeholder="mis. Bagian Hukum Setda Kota Kendari">
        </x-admin.isian>
        <x-admin.isian label="Tanggal rilis" untuk="release" wajib>
          <input id="release" type="datetime-local" class="adm-masukan" wire:model="release">
        </x-admin.isian>
        <x-admin.isian label="Tanggal penetapan" untuk="penetapan" opsional>
          <input id="penetapan" type="datetime-local" class="adm-masukan" wire:model="penetapan">
        </x-admin.isian>
        <x-admin.berkas-atau-tautan :sumber="$sumberBerkas" :berkas="$berkasBaru" :sekarang="$berkasSekarang" terima=".pdf,.zip,.rar" jenis="PDF, ZIP, atau RAR" />
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-arsip" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="arsip" catatan="beserta berkasnya" />
</div>
