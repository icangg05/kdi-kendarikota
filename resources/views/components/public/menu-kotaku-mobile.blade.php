{{-- Satu butir menu Program Kotaku di dialog footer (rekursif). Label grup bukan tautan, jadi tidak bergaya tautan. --}}
@if (isset($item['subMenu']))
  <div>
    <span class="font-semibold text-tinta">{{ $item['label'] }}</span>
    <div class="pl-2.5 flex flex-col mt-1.5 space-y-1">
      @foreach ($item['subMenu'] as $anak)
        @include('components.public.menu-kotaku-mobile', ['item' => $anak])
      @endforeach
    </div>
  </div>
@else
  <a target="_blank" rel="noopener" href="{{ $item['url'] }}" class="hover:underline flex items-center space-x-1.5">
    <span>{{ $item['label'] }}</span>
    <x-ikon name="external-link" class="w-[11px] text-black/60" />
  </a>
@endif
