{{-- Pilihan dokumen: unggah berkas atau tautan (Livewire: Concerns\BerkasAtauTautan). `sumber` = $sumberBerkas,
     `berkas` = $berkasBaru, `sekarang` = $berkasSekarang, `terima` = ekstensi input file, `jenis` = teks jenis berkas,
     `bantuanTautan` = keterangan di bawah isian tautan. --}}
@props(['sumber', 'berkas' => null, 'sekarang' => null, 'terima' => '.pdf', 'jenis' => 'PDF', 'bantuanTautan' => null])

<x-admin.isian label="Dokumen" untuk="sumberBerkas" wajib class="penuh">
  <div class="adm-opsi" role="radiogroup" aria-label="Sumber dokumen">
    <label><input type="radio" id="sumberBerkas" name="sumberBerkas" value="unggah" wire:model.live="sumberBerkas"> Unggah berkas</label>
    <label><input type="radio" name="sumberBerkas" value="tautan" wire:model.live="sumberBerkas"> Tautan</label>
  </div>
</x-admin.isian>

@if ($sumber === 'tautan')
  <x-admin.isian label="Tautan dokumen" untuk="tautan" wajib class="penuh" :bantuan="$bantuanTautan ?? 'Alamat dokumen, mis. tautan Google Drive, situs BPS, atau berkas PDF di situs lain.'">
    <input id="tautan" type="url" class="adm-masukan" wire:model="tautan" placeholder="https://…" inputmode="url" autocomplete="off">
  </x-admin.isian>
@else
  <x-admin.isian label="Berkas" untuk="berkasBaru" :wajib="! $sekarang" :opsional="(bool) $sekarang" class="penuh">
    <x-admin.unggah-berkas model="berkasBaru" :berkas="$berkas" :sekarang="$sekarang" :terima="$terima"
      :bantuan="$jenis . ', paling besar ' . \App\Support\BatasUnggah::berkasMb() . ' MB.' . ($sekarang ? ' Kosongkan bila berkas tidak diganti.' : '')" />
  </x-admin.isian>
@endif
