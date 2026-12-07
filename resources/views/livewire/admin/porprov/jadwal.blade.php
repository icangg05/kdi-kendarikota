@php($pilih = array_map('strval', $terpilih))
@php($medaliLencana = ['emas' => 'emas', 'perak' => 'perak', 'perunggu' => 'perunggu'])
<div class="adm-tumpuk">
  <x-admin.kepala judul="Jadwal & hasil" keterangan="Jadwal atlet dan tim Kota Kendari. Isi hasil setelah bertanding; pertandingan pindah ke tab Hasil di web.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="plus" /> Tambah jadwal</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar jadwal">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari cabor, nomor, atau atlet…" :terpilih="count($terpilih)">
      <label class="adm-sr" for="saring-tanggal">Tanggal</label>
      <input id="saring-tanggal" type="date" class="adm-masukan" style="width: auto; border-radius: 9999px" wire:model.live="saringTanggal">
      <label class="adm-sr" for="saring-cabor">Cabor</label>
      <select id="saring-cabor" class="adm-pilihan" wire:model.live="saringCabor">
        <option value="">Semua cabor</option>
        @foreach ($daftarCabor as $c)
          <option value="{{ $c }}">{{ $c }}</option>
        @endforeach
      </select>
      <label class="adm-sr" for="saring-status">Status</label>
      <select id="saring-status" class="adm-pilihan" wire:model.live="saringStatus">
        <option value="">Semua status</option>
        <option value="dijadwalkan">Dijadwalkan</option>
        <option value="selesai">Selesai</option>
      </select>
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="calendar-days" :judul="($saringTanggal || $saringCabor || $saringStatus) ? 'Tidak ada jadwal yang cocok dengan saringan' : 'Belum ada jadwal'" teks="Tambahkan jadwal pertandingan atlet Kendari; hasil bisa diisi belakangan.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="plus" /> Tambah jadwal</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--aksi-ikon adm-tabel--jadwal">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th scope="col"><x-admin.urut kolom="tanggal" :urut="$urut" :arah="$arah">Tanggal</x-admin.urut></th>
              <th scope="col">Jam</th>
              <th scope="col"><x-admin.urut kolom="cabor" :urut="$urut" :arah="$arah">Cabor & nomor</x-admin.urut></th>
              <th scope="col">Atlet / tim</th>
              <th scope="col">Lawan</th>
              <th scope="col">Status</th>
              <th scope="col">Hasil</th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $j)
              @php($selesai = filled($j->hasil))
              <tr wire:key="jadwal-{{ $j->id }}" @class(['terpilih' => in_array((string) $j->id, $pilih, true)])>
                <x-admin.pilih :id="$j->id" :label="$j->atlet" />
                <td data-label="Tanggal" class="kolom-tanggal" style="white-space: nowrap">{{ $j->tanggal?->locale('id')->translatedFormat('D, j M Y') }}</td>
                <td data-label="Jam" @class(["kolom-jam", "kosong" => ! $j->waktu])>{{ $j->waktu ? str_replace(':', '.', substr($j->waktu, 0, 5)) : '–' }}</td>
                <td data-label="Cabor & nomor" class="kolom-utama"><strong>{{ $j->cabor }}</strong>@if ($j->nomor)<small>{{ $j->nomor }}</small>@endif</td>
                <td data-label="Atlet / tim" class="lebar kolom-atlet"><span class="ringkas">{{ $j->atlet }}</span>@if ($j->venue)<small>{{ $j->venue }}</small>@endif</td>
                <td data-label="Lawan" @class(["kolom-lawan", "kosong" => blank($j->lawan)])>{{ $j->lawan ?: '–' }}</td>
                <td data-label="Status" class="kolom-status"><x-admin.lencana :jenis="$selesai ? 'sukses' : null">{{ $selesai ? 'Selesai' : 'Dijadwalkan' }}</x-admin.lencana></td>
                <td data-label="Hasil" @class(["kolom-hasil", "kosong" => blank($j->hasil) && ! $j->medali])>
                  {{ $j->hasil ?: '–' }}
                  @if ($j->medali)
                    <x-admin.lencana :jenis="$medaliLencana[$j->medali] ?? null" ikon="medal">{{ \App\Livewire\Admin\Porprov\Jadwal::MEDALI[$j->medali] ?? $j->medali }}</x-admin.lencana>
                  @endif
                </td>
                <td class="kolom-aksi">
                  <div class="adm-aksi">
                    <button type="button" wire:click="ubah({{ $j->id }})" title="{{ $selesai ? 'Ubah jadwal & hasil' : 'Isi hasil' }}"><x-ikon name="pencil" /><span class="adm-aksi__teks">{{ $selesai ? 'Ubah' : 'Isi hasil' }}</span></button>
                    <button type="button" wire:click="duplikasi({{ $j->id }})" title="Duplikat jadwal"><x-ikon name="copy" /><span class="adm-aksi__teks">Duplikat</span></button>
                    <button type="button" class="bahaya" wire:click="konfirmasiHapus({{ $j->id }})" title="Hapus jadwal"><x-ikon name="trash-2" /><span class="adm-aksi__teks">Hapus</span></button>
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
    <x-admin.modal :judul="$duplikat ? 'Duplikat jadwal' : ($ubahId ? 'Ubah jadwal' : 'Tambah jadwal')" ukuran="lebar">
      <form id="form-jadwal" class="adm-form" wire:submit="simpan">
        <fieldset class="adm-bagian">
          <legend class="adm-bagian__judul">Jadwal pertandingan</legend>
          <div class="adm-form adm-form--dua">
            <x-admin.isian label="Tanggal" untuk="tanggal" wajib>
              <input id="tanggal" type="date" class="adm-masukan" wire:model="tanggal">
            </x-admin.isian>
            <x-admin.isian label="Jam (WITA)" untuk="waktu" opsional>
              <input id="waktu" type="time" class="adm-masukan" wire:model="waktu">
            </x-admin.isian>
            <x-admin.isian label="Cabang olahraga" untuk="cabor" maks="100" wajib>
              <input id="cabor" aria-describedby="cabor-hitung" type="text" class="adm-masukan" wire:model="cabor" list="daftar-cabor" placeholder="mis. Karate" maxlength="100">
            </x-admin.isian>
            <x-admin.isian label="Nomor / kelas" untuk="nomor" maks="150" opsional>
              <input id="nomor" aria-describedby="nomor-hitung" type="text" class="adm-masukan" wire:model="nomor" placeholder="mis. Kumite -60 kg Putra" maxlength="150">
            </x-admin.isian>
            <x-admin.isian label="Atlet / tim Kendari" untuk="atlet" maks="255" wajib>
              <input id="atlet" aria-describedby="atlet-hitung" type="text" class="adm-masukan" wire:model="atlet" placeholder="mis. Andi Saputra" maxlength="255">
            </x-admin.isian>
            <x-admin.isian label="Lawan" untuk="lawan" maks="150" opsional>
              <input id="lawan" aria-describedby="lawan-hitung" type="text" class="adm-masukan" wire:model="lawan" list="daftar-lawan" placeholder="Kosongkan jika tidak berhadapan langsung" maxlength="150">
            </x-admin.isian>
            <x-admin.isian label="Venue" untuk="venue" maks="150" opsional class="penuh">
              <input id="venue" aria-describedby="venue-hitung" type="text" class="adm-masukan" wire:model="venue" list="daftar-venue" placeholder="mis. GOR Kendari" maxlength="150">
            </x-admin.isian>
          </div>
        </fieldset>
        <fieldset class="adm-bagian">
          <legend class="adm-bagian__judul">Hasil <small>Isi setelah pertandingan selesai. Begitu hasil terisi, pertandingan pindah ke tab Hasil di web.</small></legend>
          <div class="adm-form adm-form--dua">
            <x-admin.isian label="Hasil" untuk="hasil" maks="255" opsional>
              <input id="hasil" aria-describedby="hasil-hitung" type="text" class="adm-masukan" wire:model="hasil" placeholder="mis. Menang 3-1 / Juara 2" maxlength="255">
            </x-admin.isian>
            <x-admin.isian label="Medali" untuk="medali" opsional>
              <x-admin.pilih-cari id="medali" label="Medali" :opsi="\App\Livewire\Admin\Porprov\Jadwal::MEDALI" :nilai="$medali" semua="Tidak ada" cari="Cari medali…" wire:model="medali" />
            </x-admin.isian>
          </div>
        </fieldset>
        <datalist id="daftar-cabor">@foreach ($daftarCabor as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
        <datalist id="daftar-venue">@foreach ($daftarVenue as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
        <datalist id="daftar-lawan">@foreach ($daftarLawan as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-jadwal" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="jadwal" />
</div>
