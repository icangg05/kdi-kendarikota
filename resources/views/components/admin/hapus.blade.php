{{-- Konfirmasi hapus untuk halaman turunan App\Livewire\Admin\HalamanDaftar (satu data atau data terpilih). --}}
@props(['nama' => null, 'jumlah' => 0, 'label' => 'data', 'catatan' => null])
@if ($nama !== null || $jumlah > 0)
  <div class="adm-modal" role="alertdialog" aria-modal="true" aria-labelledby="judul-hapus" x-data="modalAdmin('batalHapus')" wire:keydown.escape.window="batalHapus">
    <div class="adm-modal__kotak adm-modal__kotak--sempit" x-on:click.outside="$wire.batalHapus()">
      <div class="adm-konfirmasi">
        <span class="adm-konfirmasi__ikon"><x-ikon name="trash-2" /></span>
        @if ($nama !== null)
          <h2 id="judul-hapus">Hapus {{ $label }} ini?</h2>
          <p><strong>{{ $nama }}</strong> akan dihapus permanen{{ $catatan ? ', ' . $catatan : '' }}. Tindakan ini tidak bisa dibatalkan.</p>
        @else
          <h2 id="judul-hapus">Hapus {{ $jumlah }} {{ $label }}?</h2>
          <p>Semua {{ $label }} yang dicentang akan dihapus permanen{{ $catatan ? ', ' . $catatan : '' }}. Tindakan ini tidak bisa dibatalkan.</p>
        @endif
      </div>
      <div class="adm-modal__kaki">
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="batalHapus">Batal</button>
        <button type="button" class="adm-tombol adm-tombol--bahaya" wire:click="{{ $nama !== null ? 'hapus' : 'hapusTerpilih' }}" wire:loading.attr="disabled">
          <x-ikon name="trash-2" /> Ya, hapus
        </button>
      </div>
    </div>
  </div>
@endif
