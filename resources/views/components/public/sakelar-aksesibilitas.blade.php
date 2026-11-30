@props(['opsi'])

{{-- Satu baris sakelar di panel aksesibilitas (dipakai di dalam x-data="aksesibilitas"). --}}
<button type="button" role="switch" :aria-checked="aktif('{{ $opsi['kunci'] }}')" x-on:click="alih('{{ $opsi['kunci'] }}')"
  class="group flex w-full items-center gap-3 py-2.5 text-left">
  <x-ikon :name="$opsi['ikon']" class="size-5 shrink-0 text-nthmain" />
  <span class="min-w-0 flex-1">
    <span class="block text-sm font-medium">{{ $opsi['label'] }}</span>
    <span class="block text-xs text-slate-600">{{ $opsi['keterangan'] }}</span>
  </span>
  <span aria-hidden="true" :class="aktif('{{ $opsi['kunci'] }}') ? 'bg-nthmain' : 'bg-slate-300 group-hover:bg-slate-400'"
    class="relative h-6 w-11 shrink-0 rounded-full transition-colors">
    <span :class="aktif('{{ $opsi['kunci'] }}') && 'translate-x-5'" class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow-sm transition-transform"></span>
  </span>
</button>
