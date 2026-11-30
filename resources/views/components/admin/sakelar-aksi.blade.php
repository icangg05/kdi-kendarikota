{{-- Sakelar di baris tabel yang langsung menyimpan lewat wire:click (mis. popup aktif, tampil di beranda).
     Tombol role="switch", bukan checkbox: checkbox yang sudah diklik menyimpan status centangnya sendiri di browser dan
     tidak lagi mengikuti atribut checked dari server, sehingga bisa terlihat menyala padahal datanya mati (mengaktifkan
     satu popup menonaktifkan popup lain di server). Tombol tidak punya status sendiri: tampilannya selalu aria-checked
     hasil render terakhir. Sakelar di dalam form tetap memakai <x-admin.sakelar> (wire:model). --}}
@props(['nyala', 'aksi', 'label', 'terkunci' => false, 'judul' => null])
<span class="adm-sakelar" @if ($judul) title="{{ $judul }}" @endif>
  <button type="button" role="switch" class="adm-sakelar__tombol" aria-checked="{{ $nyala ? 'true' : 'false' }}" aria-label="{{ $label }}"
    wire:click="{{ $aksi }}" @disabled($terkunci)></button>
</span>
