@php($pilih = array_map('strval', $terpilih))
@php($status = \App\Livewire\Admin\Ppid\Permohonan::STATUS)
<div class="adm-tumpuk">
  <x-admin.kepala judul="Permohonan informasi" keterangan="Permohonan dari form publik PPID. Konfirmasi setiap permohonan dan lampirkan dokumen balasan bila disetujui." />

  <section class="adm-kartu" aria-label="Daftar permohonan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nomor registrasi, nama, atau rincian…" :terpilih="count($terpilih)">
      <label class="adm-sr" for="saring-status">Saring status</label>
      <select id="saring-status" class="adm-pilihan" wire:model.live="saringStatus">
        <option value="">Semua status ({{ $jumlahStatus->sum() }})</option>
        @foreach ($status as $kunci => $s)
          <option value="{{ $kunci }}">{{ $s['label'] }} ({{ $jumlahStatus[$kunci] ?? 0 }})</option>
        @endforeach
      </select>
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="inbox" :judul="$saringStatus ? 'Tidak ada permohonan berstatus ' . mb_strtolower($status[$saringStatus]['label']) : 'Belum ada permohonan'" teks="Permohonan masuk dari form permohonan informasi di portal PPID." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--ppid">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nomor" :urut="$urut" :arah="$arah">No. registrasi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Pemohon</x-admin.urut></th>
              <th scope="col">Rincian</th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Diajukan</x-admin.urut></th>
              <th scope="col">Status</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="permohonan-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nomor_registrasi" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="No. registrasi" class="kolom-utama" style="white-space: nowrap"><strong>{{ $a->nomor_registrasi }}</strong></td>
                <td data-label="Pemohon">{{ $a->nama_pemohon }}<small>{{ $a->pekerjaan }}</small></td>
                <td data-label="Rincian" class="lebar kolom-sub"><span class="ringkas">{{ $a->rincian_informasi }}</span></td>
                <td data-label="Diajukan" class="kolom-meta" style="white-space: nowrap">{{ $a->tanggal_diajukan ? \Illuminate\Support\Carbon::parse($a->tanggal_diajukan)->translatedFormat('j M Y') : '' }}</td>
                <td data-label="Status" class="kolom-kanan"><x-admin.lencana :jenis="$status[$a->status]['lencana'] ?? null">{{ $status[$a->status]['label'] ?? $a->status }}</x-admin.lencana></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="konfirmasi({{ $a->id }})"><x-ikon name="circle-check" /><span class="adm-aksi__teks">Konfirmasi</span></button>
                    <a href="{{ route('ppid.permohonan.ubah', $a->id) }}" wire:navigate><x-ikon name="eye" /><span class="adm-aksi__teks">Rincian</span></a>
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

  @if ($konfirmasiTerbuka)
    <x-admin.modal judul="Konfirmasi permohonan informasi" tutup="tutupKonfirmasi">
      <form id="form-konfirmasi" class="adm-form" wire:submit="simpanKonfirmasi">
        <x-admin.isian label="Status konfirmasi" galat="status" wajib>
          <div class="adm-opsi" role="radiogroup">
            @foreach ($status as $kunci => $s)
              <label><input type="radio" name="status" value="{{ $kunci }}" wire:model="status"> {{ $s['label'] }}</label>
            @endforeach
          </div>
        </x-admin.isian>
        <x-admin.isian label="Catatan" untuk="catatan" opsional bantuan="Tampil bagi pemohon di halaman Lacak Status.">
          <textarea id="catatan" class="adm-teks" rows="4" wire:model="catatan" placeholder="Tambahkan catatan…"></textarea>
        </x-admin.isian>
        <x-admin.isian label="Dokumen balasan" untuk="berkasBaru" opsional>
          <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkasBaru" :sekarang="$lampiran" terima=".pdf" hapus="kosongkanBerkas" :dihapus="$kosongkanBerkas"
            :bantuan="'Hanya PDF, paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.'" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupKonfirmasi">Batal</button>
        <button type="submit" form="form-konfirmasi" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpanKonfirmasi,berkasBaru"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="permohonan" catatan="termasuk foto KTP dan pengajuan keberatan dengan nomor yang sama" />
</div>
