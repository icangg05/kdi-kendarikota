{{-- Sakelar boolean dengan label dan bantuan. --}}
@props(['model', 'label', 'bantuan' => null, 'live' => false])
<label class="adm-sakelar">
  <input type="checkbox" role="switch" @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif {{ $attributes }}>
  <span class="adm-sakelar__teks">
    <strong>{{ $label }}</strong>
    @if ($bantuan)
      <span class="adm-bantuan">{{ $bantuan }}</span>
    @endif
  </span>
</label>
