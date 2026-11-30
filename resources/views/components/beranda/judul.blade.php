@props(['judul', 'aksen' => null, 'keterangan' => null, 'id' => null, 'tengah' => false, 'terang' => false])

{{-- Judul seksi beranda (gaya remake): judul sans tipis, kata penekanan serif miring (font-aksen). Tanpa label kecil di atas
     judul (eyebrow): judul berdiri sendiri, info pendukung masuk `keterangan`.
     Slot opsional di kanan (tab, tautan). `tengah` untuk judul rata tengah, `terang` untuk di atas latar gelap.
     Slot `depan` (opsional, mis. logo acara): di kiri judul sejajar tengah; di ponsel di atas judul. --}}
<div {{ $attributes->class([
  'mb-8 flex flex-col gap-4 lg:mb-12',
  'items-center text-center' => $tengah,
  'lg:flex-row lg:items-end lg:justify-between lg:gap-10' => ! $tengah,
]) }}>
  <div @class(['min-w-0', 'flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-6' => isset($depan)])>
    @isset($depan)
      {{ $depan }}
    @endisset
    <h2 @if ($id) id="{{ $id }}" @endif
      @class(['text-balance text-[2rem] font-light leading-[1.05] tracking-tight lg:text-[3.25rem]', 'text-tinta' => ! $terang, 'text-white' => $terang])>
      {{ $judul }}
      @if ($aksen)
        <span @class(['font-aksen italic', 'text-slate-500' => ! $terang, 'text-white/75' => $terang])>{{ $aksen }}</span>
      @endif
    </h2>
  </div>

  @if ($keterangan || $slot->isNotEmpty())
    <div @class(['shrink-0 text-sm leading-relaxed', 'max-w-xl' => $tengah, 'lg:max-w-sm' => ! $tengah, 'text-slate-600' => ! $terang, 'text-white/70' => $terang])>
      @if ($keterangan)
        <p>{{ $keterangan }}</p>
      @endif
      {{ $slot }}
    </div>
  @endif
</div>
