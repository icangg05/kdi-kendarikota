@php($pilih = array_map('strval', $terpilih))
@php($status = \App\Livewire\Admin\Ppid\Keberatan::STATUS)
<div class="adm-tumpuk">
  <x-admin.kepala judul="Pengajuan keberatan" keterangan="Keberatan warga atas layanan informasi publik. Tindak lanjuti lalu tandai selesai dengan catatan." />

  <section class="adm-kartu" aria-label="Daftar pengajuan keberatan">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nomor registrasi, nama, atau alasan…" :terpilih="count($terpilih)">
      <label class="adm-sr" for="saring-status">Saring status</label>
      <select id="saring-status" class="adm-pilihan" wire:model.live="saringStatus">
        <option value="">Semua status ({{ $jumlahStatus->sum() }})</option>
        @foreach ($status as $kunci => $s)
          <option value="{{ $kunci }}">{{ $s['label'] }} ({{ $jumlahStatus[$kunci] ?? 0 }})</option>
        @endforeach
      </select>
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="message-square-warning" judul="Belum ada pengajuan keberatan" teks="Pengajuan masuk dari form keberatan di portal PPID." />
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--ppid">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nomor" :urut="$urut" :arah="$arah">No. registrasi</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Pemohon</x-admin.urut></th>
              <th scope="col">Alasan</th>
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Diajukan</x-admin.urut></th>
              <th scope="col">Status</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="keberatan-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->nomor_registrasi" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="No. registrasi" class="kolom-utama" style="white-space: nowrap"><strong>{{ $a->nomor_registrasi }}</strong></td>
                <td data-label="Pemohon">{{ $a->nama_pemohon }}</td>
                <td data-label="Alasan" class="lebar kolom-sub"><span class="ringkas">{{ $a->alasan }}</span></td>
                <td data-label="Diajukan" class="kolom-meta" style="white-space: nowrap">{{ $a->tanggal_diajukan ? \Illuminate\Support\Carbon::parse($a->tanggal_diajukan)->translatedFormat('j M Y') : '' }}</td>
                <td data-label="Status" class="kolom-kanan"><x-admin.lencana :jenis="$status[$a->status]['lencana'] ?? null">{{ $status[$a->status]['label'] ?? $a->status }}</x-admin.lencana></td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="konfirmasi({{ $a->id }})"><x-ikon name="circle-check" /><span class="adm-aksi__teks">Konfirmasi</span></button>
                    <button type="button" wire:click="rincian({{ $a->id }})"><x-ikon name="eye" /><span class="adm-aksi__teks">Rincian</span></button>
                    <a href="{{ route('ppid.keberatan.ubah', $a->id) }}" wire:navigate><x-ikon name="pencil" /><span class="adm-aksi__teks">Ubah</span></a>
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

  @if ($dataRincian)
    @php($r = $dataRincian)
    <x-admin.modal :judul="'Keberatan ' . $r->nomor_registrasi" ukuran="lebar" tutup="tutupRincian">
      <div class="adm-form">
        <section class="adm-bagian">
          <h3 class="adm-bagian__judul">Identitas pemohon</h3>
          <dl class="adm-rincian">
            <dt>Nama pemohon</dt><dd>{{ $r->nama_pemohon }}</dd>
            <dt>Nomor KTP</dt><dd>{{ $r->nomor_ktp }}</dd>
            <dt>Alamat</dt><dd>{{ $r->alamat_pemohon }}</dd>
            <dt>Pekerjaan</dt><dd>{{ $r->pekerjaan }}</dd>
            <dt>Nomor HP</dt><dd>{{ $r->no_hp_pemohon }}</dd>
          </dl>
        </section>
        <section class="adm-bagian">
          <h3 class="adm-bagian__judul">Kuasa pemohon</h3>
          <dl class="adm-rincian">
            <dt>Nama</dt><dd>{{ $r->nama_kuasa_pemohon ?: '–' }}</dd>
            <dt>Alamat</dt><dd>{{ $r->alamat_kuasa_pemohon ?: '–' }}</dd>
            <dt>Nomor HP</dt><dd>{{ $r->no_hp_kuasa_pemohon ?: '–' }}</dd>
          </dl>
        </section>
        <section class="adm-bagian">
          <h3 class="adm-bagian__judul">Pengajuan keberatan</h3>
          <dl class="adm-rincian">
            <dt>Tujuan penggunaan</dt><dd>{{ $r->tujuan_penggunaan ?: '–' }}</dd>
            <dt>Kasus posisi</dt><dd>{{ $r->kasus_posisi }}</dd>
            <dt>Alasan</dt><dd>{{ $r->alasan }}</dd>
            <dt>Tanggal diajukan</dt><dd>{{ $r->tanggal_diajukan ? \Illuminate\Support\Carbon::parse($r->tanggal_diajukan)->translatedFormat('j F Y') : '' }}</dd>
            <dt>Status</dt><dd><x-admin.lencana :jenis="$status[$r->status]['lencana'] ?? null">{{ $status[$r->status]['label'] ?? $r->status }}</x-admin.lencana></dd>
            @if (filled($r->catatan))
              <dt>Catatan</dt><dd>{{ $r->catatan }}</dd>
            @endif
          </dl>
        </section>
      </div>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupRincian">Tutup</button>
        <button type="button" class="adm-tombol" wire:click="konfirmasi({{ $r->id }})"><x-ikon name="circle-check" /> Konfirmasi</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  @if ($konfirmasiTerbuka)
    <x-admin.modal judul="Konfirmasi pengajuan keberatan" tutup="tutupKonfirmasi">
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
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutupKonfirmasi">Batal</button>
        <button type="submit" form="form-konfirmasi" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpanKonfirmasi"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="pengajuan keberatan" />
</div>
