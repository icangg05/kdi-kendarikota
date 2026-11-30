@props(['id', 'label' => 'baris ini'])
<td class="kolom-pilih">
  <input type="checkbox" class="adm-centang" value="{{ $id }}" wire:model.live="terpilih" aria-label="Pilih {{ $label }}">
</td>
