@inject('portal', 'App\Support\PortalData')

@php
  $menu = config('menu');
  $megaMenu = [
    ['label' => $menu['profil']['label'], 'item' => $menu['profil']['menu']],
    // Direktori: Aplikasi Layanan (direktori layanan digital) lalu kategori lokasi.
    ['label' => 'Direktori', 'item' => [\App\Support\PortalData::MENU_APLIKASI, ...$portal->direktori()->map(fn ($d) => [
      'title' => $d->nama, 'href' => '/direktori/' . $d->slug, 'description' => $d->deskripsi,
    ])->all()]],
    ['label' => $menu['event']['label'], 'item' => $menu['event']['menu']],
  ];
  // Tautan internal header memakai wire:navigate (pindah halaman tanpa muat ulang penuh).
  $kelasTautan = 'inline-flex h-9 items-center gap-1 whitespace-nowrap rounded-full px-2.5 text-[13px] font-medium transition-colors hover:bg-white/10 focus-visible:outline-white xl:px-3.5';
  $kelasAktif = '!bg-white !text-main';

  // Halaman aktif: ditandai aria-current + pil putih (desktop) / teks tebal (mobile).
  $aktif = fn (string $url): bool => $url === '/' ? request()->is('/') : request()->is(ltrim(strtok($url, '?#'), '/') . '*');
  $grupAktif = fn (array $grup): bool => collect($grup['item'])->contains(fn ($item) => $aktif($item['href']));
@endphp

{{-- Navbar (semua halaman publik): bentuk pil dari remake, warna tetap biru navy portal (main #173454).
     Logo di kiri, menu dalam pil di tengah, pilihan bahasa ID/EN dan tombol darurat 112 di kanan.
     Di atas foto hero bilahnya navy tembus pandang; setelah digulir menjadi navy pekat. --}}
<nav x-data="{ gulir: false, menuMobile: false, laci: false, laciSiap: false }" x-init="gulir = window.scrollY > 60" x-on:scroll.window="gulir = window.scrollY > 60"
  x-effect="if (menuMobile && !laci) { laci = true; $nextTick(() => laciSiap = true) }"
  aria-label="Menu utama" class="fixed inset-x-0 top-0 z-[995] px-3 pt-3 lg:px-6 lg:pt-4">
  <div :class="gulir ? 'bg-main/95 shadow-[0_14px_36px_-18px_rgb(23_52_84/0.75)]' : 'bg-main/45'"
    class="mx-auto flex h-14 max-w-[1580px] items-center justify-between gap-3 rounded-full pl-4 pr-2 text-white ring-1 ring-white/10 backdrop-blur-md transition-all duration-300 lg:h-16 lg:pl-5">
    <a href="/" wire:navigate class="shrink-0" aria-label="Beranda kendarikota.go.id">
      <img src="/img/logo.svg" alt="" class="w-36 lg:w-36 xl:w-48" width="476" height="86" />
    </a>

    {{-- Menu desktop: pil biru transparan, halaman aktif pil putih --}}
    <ul class="hidden items-center gap-0.5 rounded-full bg-white/10 p-1 ring-1 ring-white/15 lg:flex">
      <li><a href="/" wire:navigate @if ($aktif('/')) aria-current="page" @endif @class([$kelasTautan, $kelasAktif => $aktif('/')])>Beranda</a></li>

      @foreach ($megaMenu as $grup)
        <li class="relative" x-data="{ buka: false }" x-on:mouseenter="buka = true" x-on:mouseleave="buka = false"
          x-on:keydown.escape="buka = false">
          <button type="button" x-on:click="buka = !buka" :aria-expanded="buka" @class([$kelasTautan, $kelasAktif => $grupAktif($grup)])>
            {{ $grup['label'] }}
            <x-ikon name="chevron-down" ::class="buka && 'rotate-180'" class="size-3 transition duration-300" />
          </button>
          <div x-show="buka" x-cloak x-transition.opacity.duration.150ms class="absolute left-0 top-full pt-2">
            <ul class="grid w-[600px] grid-cols-2 gap-1 rounded-3xl bg-white p-3 text-tinta shadow-[0_24px_60px_-24px_rgb(20_22_27/0.45)] ring-1 ring-black/5">
              @foreach ($grup['item'] as $item)
                <li>
                  <a href="{{ $item['href'] }}" wire:navigate @if ($aktif($item['href'])) aria-current="page" @endif
                    @class(['block space-y-1 rounded-2xl p-3 leading-none outline-none transition-colors hover:bg-krem focus-visible:bg-krem', 'bg-krem' => $aktif($item['href'])])>
                    <div class="text-sm font-semibold leading-none">{{ $item['title'] }}</div>
                    <p class="line-clamp-2 text-[13px] leading-snug text-slate-600">{{ $item['description'] }}</p>
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        </li>
      @endforeach

      {{-- Tautan tunggal; yang terakhir (Laporan Keuangan) menempati slot bekas Program Kotaku, yang kini di footer. --}}
      @foreach ($menu['tunggal'] as $tautan)
        <li><a href="{{ $tautan['url'] }}" wire:navigate @if ($aktif($tautan['url'])) aria-current="page" @endif @class([$kelasTautan, $kelasAktif => $aktif($tautan['url'])])>{{ $tautan['label'] }}</a></li>
      @endforeach
    </ul>

    <div class="flex shrink-0 items-center gap-1.5">
      <x-public.pilih-bahasa class="hidden sm:inline-flex" />
      {{-- 112: nomor tanggap darurat nasional (bebas pulsa). --}}
      <a href="tel:112" aria-label="Panggilan darurat 112"
        class="inline-flex h-10 items-center gap-1.5 rounded-full bg-darurat px-3.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus-visible:outline-white">
        <x-ikon name="phone" class="size-4" /> 112
      </a>
      <button type="button" x-on:click="menuMobile = true" :aria-expanded="menuMobile" aria-label="Buka menu"
        class="flex size-10 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/15 focus-visible:outline-white lg:hidden">
        <x-ikon name="align-justify" class="size-5" />
      </button>
    </div>
  </div>

  {{-- Menu mobile (drawer kanan). Isinya baru dibuat (x-if) saat menu pertama kali dibuka, tidak ikut disalin ke <body> dan
       diinisialisasi Alpine saat halaman dimuat (pola `malas` <x-dialog>; navbar di luar komponen Livewire, jadi tidak
       ditambal morph). `laciSiap` menyala satu tick setelah isinya dibuat supaya geser masuk tetap berjalan. --}}
  <template x-teleport="body">
    <template x-if="laci">
    <div x-show="laciSiap && menuMobile" x-cloak x-kembali-tutup="menuMobile" class="lg:hidden" x-on:keydown.escape.window="menuMobile = false">
      <div x-show="laciSiap && menuMobile" x-transition.opacity x-on:click="menuMobile = false" class="fixed inset-0 z-[99998] bg-tinta/70 backdrop-blur-sm"></div>
      <div x-show="laciSiap && menuMobile" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 z-[99999] h-full w-[85%] overflow-y-scroll rounded-l-[2rem] bg-krem p-6 py-10 text-tinta shadow-lg sm:max-w-sm">
        <button type="button" x-on:click="menuMobile = false" aria-label="Tutup menu"
          class="absolute right-3 top-3 flex size-11 items-center justify-center rounded-full bg-white text-slate-600 ring-1 ring-black/5 hover:text-tinta">
          <x-ikon name="x" class="size-5" />
        </button>

        <img src="/img/logo-hitam.svg" alt="" class="mb-5 w-36" width="476" height="86" decoding="async" />
        <x-public.pilih-bahasa terang class="mb-4 sm:hidden" />

        <div x-data="{ terbuka: null }" class="w-full">
          <div class="border-b border-black/10"><a href="/" wire:navigate x-on:click="menuMobile = false" @if ($aktif('/')) aria-current="page" @endif @class(['block py-3.5 text-[15px] font-medium hover:underline', 'font-semibold text-nthmain' => $aktif('/')])>Beranda</a></div>

          @foreach ($megaMenu as $i => $grup)
            <div class="border-b border-black/10">
              <button type="button" x-on:click="terbuka = terbuka === {{ $i }} ? null : {{ $i }}" :aria-expanded="terbuka === {{ $i }}"
                class="flex w-full items-center justify-between py-4 text-[15px] font-medium hover:underline">
                {{ $grup['label'] }}
                <x-ikon name="chevron-down" ::class="terbuka === {{ $i }} && 'rotate-180'"
                  class="size-4 shrink-0 text-slate-500 transition-transform duration-200" />
              </button>
              <div x-show="terbuka === {{ $i }}" x-collapse x-cloak>
                <div class="flex flex-col space-y-1.5 pb-4 text-sm">
                  @foreach ($grup['item'] as $item)
                    <a href="{{ $item['href'] }}" wire:navigate x-on:click="menuMobile = false" @if ($aktif($item['href'])) aria-current="page" @endif @class(['py-1 text-slate-700 hover:underline', 'font-semibold !text-nthmain' => $aktif($item['href'])])>{{ $item['title'] }}</a>
                  @endforeach
                </div>
              </div>
            </div>
          @endforeach

          @foreach ($menu['tunggal'] as $tautan)
            <div class="border-b border-black/10"><a href="{{ $tautan['url'] }}" wire:navigate x-on:click="menuMobile = false" @if ($aktif($tautan['url'])) aria-current="page" @endif @class(['block py-3.5 text-[15px] font-medium hover:underline', 'font-semibold text-nthmain' => $aktif($tautan['url'])])>{{ $tautan['label'] }}</a></div>
          @endforeach
        </div>

        <a href="tel:112" class="mt-6 flex min-h-12 items-center justify-center gap-2 rounded-full bg-darurat text-sm font-semibold text-white">
          <x-ikon name="phone" class="size-4" /> Panggilan darurat 112
        </a>
      </div>
    </div>
    </template>
  </template>
</nav>
