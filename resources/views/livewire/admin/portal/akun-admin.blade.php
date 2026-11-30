@php
  $pilih = array_map('strval', $terpilih);
  $peranDikelola = \App\Livewire\Admin\Portal\AkunAdmin::PERAN;
  $sandi = \App\Livewire\Admin\Portal\AkunAdmin::SANDI_BAWAAN;
  $label = fn (string $peran) => \App\Admin\Panel::labelPeran($peran);
  $jenisLencana = ['admin-ppid' => 'info', 'admin-ipkd' => 'sukses', 'admin-porprov' => 'emas'];
@endphp
<div class="adm-tumpuk">
  <x-admin.kepala judul="Akun admin" keterangan="Akun admin panel PPID, IPKD, dan Porprov. Tiap akun hanya bisa masuk ke panel perannya sendiri; akun OPD dikelola admin PPID.">
    <button type="button" class="adm-tombol" wire:click="tambah"><x-ikon name="user-plus" /> Tambah akun</button>
  </x-admin.kepala>

  <section class="adm-kartu" aria-label="Daftar akun admin">
    <x-admin.alat :reset="$adaFilter" placeholder="Cari nama atau email…" :terpilih="count($terpilih)">
      <label class="adm-sr" for="saring-peran">Saring peran</label>
      <select id="saring-peran" class="adm-pilihan" wire:model.live="saringPeran">
        <option value="">Semua peran ({{ $jumlahPeran->sum() }})</option>
        @foreach ($peranDikelola as $peran)
          <option value="{{ $peran }}">{{ $label($peran) }} ({{ $jumlahPeran[$peran] ?? 0 }})</option>
        @endforeach
      </select>
    </x-admin.alat>

    @if ($data->isEmpty())
      <x-admin.kosong-daftar :cari="$cari" ikon="users" :judul="$saringPeran ? 'Belum ada akun ' . $label($saringPeran) : 'Belum ada akun admin'"
        teks="Buat akun untuk petugas yang mengelola panel PPID, IPKD, atau Porprov.">
        <button type="button" class="adm-tombol adm-tombol--kecil" wire:click="tambah"><x-ikon name="user-plus" /> Tambah akun</button>
      </x-admin.kosong-daftar>
    @else
      <div class="adm-tabel-wadah">
        <table class="adm-tabel adm-tabel--aksi-penuh adm-tabel--akun">
          <thead>
            <tr>
              <x-admin.pilih-semua :data="$data" :terpilih="$terpilih" />
              <th class="kolom-no" scope="col">#</th>
              <th scope="col"><x-admin.urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="email" :urut="$urut" :arah="$arah">Email</x-admin.urut></th>
              <th scope="col"><x-admin.urut kolom="peran" :urut="$urut" :arah="$arah">Peran</x-admin.urut></th>
              <th class="kolom-aksi" scope="col"><span class="adm-sr">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $a)
              <tr wire:key="akun-{{ $a->id }}" @class(['terpilih' => in_array((string) $a->id, $pilih, true)])>
                <x-admin.pilih :id="$a->id" :label="$a->name" />
                <td class="kolom-no">{{ $data->firstItem() + $loop->index }}</td>
                <td data-label="Nama" class="kolom-utama"><strong>{{ $a->name }}</strong></td>
                <td data-label="Email" class="kolom-email">{{ $a->email }}</td>
                <td data-label="Peran" class="kolom-peran">
                  <x-admin.lencana :jenis="$jenisLencana[$a->role] ?? null">{{ $label($a->role) }}</x-admin.lencana>
                  @if ($panelPeran[$a->role] ?? null)
                    <small>Masuk di /{{ $panelPeran[$a->role]->awalan }}</small>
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
    <x-admin.modal :judul="$ubahId ? 'Ubah akun' : 'Tambah akun'" :keterangan="$ubahId ? null : 'Kata sandi awal ' . $sandi . '. Pemilik akun menggantinya lewat Profil saya setelah masuk.'">
      <form id="form-akun" class="adm-form adm-form--dua" wire:submit="simpan">
        <x-admin.isian label="Nama" untuk="name" wajib class="penuh">
          <input id="name" type="text" class="adm-masukan" wire:model="name" placeholder="mis. Petugas PPID Diskominfo" autocomplete="off">
        </x-admin.isian>
        <x-admin.isian label="Email" untuk="email" wajib bantuan="Dipakai untuk masuk ke panel.">
          <input id="email" type="email" class="adm-masukan" wire:model="email" autocomplete="off">
        </x-admin.isian>
        <x-admin.isian label="Peran" untuk="role" wajib bantuan="Menentukan satu-satunya panel yang bisa dimasuki akun ini.">
          <x-admin.pilih-cari id="role" label="Peran" :opsi="collect($peranDikelola)->mapWithKeys(fn ($p) => [$p => $label($p) . ' (/' . $panelPeran[$p]?->awalan . ')'])" :nilai="$role" cari="Cari peran…" wire:model="role" />
        </x-admin.isian>
      </form>
      <x-slot:kaki>
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="tutup">Batal</button>
        <button type="submit" form="form-akun" class="adm-tombol" wire:loading.attr="disabled" wire:target="simpan"><x-ikon name="save" /> Simpan</button>
      </x-slot:kaki>
    </x-admin.modal>
  @endif

  <x-admin.atur-ulang-sandi :akun="$aturUlangData" :sandi="$sandi" />

  <x-admin.hapus :nama="$hapusNama" :jumlah="$konfirmasiTerpilih ? count($terpilih) : 0" label="akun" catatan="dan pemiliknya tidak bisa masuk lagi" />
</div>
