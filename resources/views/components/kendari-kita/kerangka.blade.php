@props(['judul', 'aksen' => null, 'keterangan' => null, 'href', 'sempit' => false, 'menu' => null, 'remah' => null, 'labelNav' => 'Halaman Kendari Kita', 'tetangga' => true, 'arus' => 'page', 'gambar' => null, 'ringkas' => false, 'portalAplikasi' => true])
@inject('portal', 'App\Support\PortalData')

@php
  // Bawaan: halaman "Kendari Kita" (menu Profil, config/menu.php); urutan menu menentukan pil aktif serta tautan
  // Sebelumnya/Berikutnya di bawah isi. Halaman lain (mis. Direktori) mengirim `menu` sendiri ([title, href]),
  // `remah` (breadcrumb di antara Beranda dan halaman ini: [[label, href|null], ...], item terakhir = halaman ini),
  // `labelNav`, dan `tetangga` (false = tanpa kartu Sebelumnya/Berikutnya). Item menu boleh membawa `jumlah` (angka di pil;
  // 0 = pil diredupkan). `arus`: nilai aria-current pil aktif ("page", atau "true" bila pil hanya induk halaman ini).
  // `menu` = [] : tanpa deretan pil (halaman tunggal, mis. Aplikasi). `portalAplikasi` = false : tanpa seksi
  // "Aplikasi layanan" di bawah isi (halaman Aplikasi itu sendiri). Item ber-`'pil' => false` (mis. Porprov di menu
  // Event) hanya tampil di navbar, tidak di deretan pil maupun Sebelumnya/Berikutnya.
  $menu = array_values(array_filter($menu ?? config('menu.profil.menu'), fn ($m) => $m['pil'] ?? true));
  $indeks = collect($menu)->search(fn ($m) => $m['href'] === $href);
  $sekarang = $indeks === false ? null : $menu[$indeks];
  $sebelum = $indeks ? $menu[$indeks - 1] : null;
  $berikut = $indeks !== false && $indeks < count($menu) - 1 ? $menu[$indeks + 1] : null;
  // Tinggi hero SAMA di semua halaman dalam (patokan: halaman Profil): tetap 380px ponsel / 480px desktop (bukan min-h, jadi
  // judul 2 baris + deskripsi panjang tidak memanjangkannya; isi rata bawah dan memakai sedikit ruang atas), judul sama besar.
  // `ringkas` kini hanya merapatkan jarak isi di bawah hero (halaman tugas: Agenda, Pengumuman, PPID, Porprov, dst.).
  // `gambar`: foto hero khusus halaman ini (mis. foto lokasi direktori) bila berkasnya ada; selain itu foto hero halaman.
  $gambar = \App\Support\Gambar::ada($gambar) ? $gambar : $portal->heroPageImage()?->image;
  // Foto hero dekoratif: versi kecil WebP (App\Support\Gambar), ponsel mengambil yang 828px.
  $heroKecil = \App\Support\Gambar::kecil($gambar, 828, 'slider');
  $heroBesar = \App\Support\Gambar::kecil($gambar, 1600, 'slider');
  $bayanganTeks = '[text-shadow:0_1px_2px_rgb(0_0_0/0.6),0_2px_16px_rgb(0_0_0/0.5)]';
  $kelasTetangga = 'group flex min-h-20 items-center gap-4 rounded-3xl bg-white p-4 ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgb(20_22_27/0.35)] hover:ring-nthmain/30 motion-reduce:hover:translate-y-0 sm:p-5';
  $kelasPanah = 'flex size-10 shrink-0 items-center justify-center rounded-full bg-krem text-nthmain transition group-hover:bg-main group-hover:text-white';
@endphp

{{-- Kerangka halaman Kendari Kita dalam dunia beranda: hero foto ringkas (judul putih dengan aksen serif miring, seperti
     hero beranda), deretan pil antarhalaman yang menumpang di tepi bawah foto (seperti kartu kaca beranda), isi di
     dasar krem, tautan Sebelumnya/Berikutnya, lalu Portal Aplikasi beranda (pengganti Akses Cepat).
     `sempit`: tautan Sebelumnya/Berikutnya selebar artikel (max-w-3xl) untuk halaman bacaan satu kolom.
     Slot `samping` (opsional, mis. logo acara Porprov): di kanan hero sejajar bawah teks, desktop saja; hero ponsel
     bertinggi tetap sehingga halaman menaruh versi ponselnya sendiri di awal isi. --}}
<div class="bg-krem text-tinta">
  <section class="relative isolate overflow-hidden bg-tinta">
    <img src="{{ $heroBesar }}" srcset="{{ $heroKecil }} 828w, {{ $heroBesar }} 1600w" sizes="100vw" alt="" fetchpriority="high"
        class="absolute inset-0 -z-10 size-full object-cover object-center" />
    <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-b from-black/70 via-black/45 to-black/80"></div>

    <div class="container flex h-[380px] flex-col justify-end pb-16 pt-28 lg:h-[480px] lg:pb-20 lg:pt-36">
      <div @class(['lg:flex lg:items-end lg:justify-between lg:gap-12' => isset($samping)])>
      <div class="min-w-0">
      <nav aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-white [text-shadow:0_1px_3px_rgb(0_0_0/0.85),0_0_16px_rgb(0_0_0/0.6)] lg:text-sm">
          <li><a href="/" wire:navigate class="underline-offset-4 hover:underline">Beranda</a></li>
          @foreach ($remah ?? [['Profil', null], [$sekarang['title'] ?? trim($judul . ' ' . $aksen, ' .'), null]] as [$label, $tautan])
            <li aria-hidden="true"><x-ikon name="chevron-right" class="size-3.5 opacity-70" /></li>
            @if ($loop->last)
              <li aria-current="page" class="font-semibold">{{ $label }}</li>
            @elseif ($tautan)
              <li><a href="{{ $tautan }}" wire:navigate class="underline-offset-4 hover:underline">{{ $label }}</a></li>
            @else
              <li>{{ $label }}</li>
            @endif
          @endforeach
        </ol>
      </nav>

      <h1 class="mt-4 max-w-4xl text-balance text-[2.25rem] font-semibold leading-[1.05] tracking-tight text-white [text-shadow:0_2px_28px_rgb(0_0_0/0.45)] motion-safe:animate-muncul lg:mt-5 lg:text-[3.75rem]">
        {{ $judul }}
        @if ($aksen)
          <span class="font-aksen font-normal italic">{{ $aksen }}</span>
        @endif
      </h1>

      @if ($keterangan)
        <p class="mt-3 max-w-2xl text-sm font-medium leading-relaxed text-white/90 {{ $bayanganTeks }} lg:mt-4 lg:text-base">{{ $keterangan }}</p>
      @endif
      </div>
      @isset($samping)
        <div class="hidden shrink-0 lg:block">{{ $samping }}</div>
      @endisset
      </div>
    </div>
  </section>

  @if (count($menu))
  {{-- Pil antarhalaman (Alpine "pilProfil" di app.js). Klik pil: posisi gulir halaman dan posisi geser deretan pil
       tetap (wire:navigate.preserve-scroll + posisi geser disimpan). Dibuka langsung: pil aktif digulir ke tengah. --}}
  <nav id="navigasi-kendari-kita" aria-label="{{ $labelNav }}" class="container relative z-10 -mt-7 scroll-mt-24">
    {{-- Wadah kaca tetap membulat; tepi yang masih menyimpan pil tersembunyi memudar. Cincin fokus memakai ring-inset
         supaya tidak terpotong overflow deretan. Deretan `relative`: teks sr-only (position absolute) di dalam pil harus
         ikut terpotong overflow deretan; tanpa itu teks tersebut melebarkan halaman di ponsel. --}}
    <div class="rounded-full bg-white/90 p-1.5 shadow-[0_20px_50px_-24px_rgb(0_0_0/0.5)] ring-1 ring-black/5 backdrop-blur-md lg:w-max lg:max-w-full">
    <ul x-data="pilProfil" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
      class="relative flex gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
      @foreach ($menu as $m)
        <li class="shrink-0">
          <a href="{{ $m['href'] }}" wire:navigate.preserve-scroll x-on:click="simpan()" @if ($m['href'] === $href) aria-current="{{ $arus }}" @endif
            @class([
              'inline-flex min-h-10 items-center whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset',
              'bg-main text-white focus-visible:ring-white/90' => $m['href'] === $href,
              'text-tinta hover:bg-krem focus-visible:ring-nthmain' => $m['href'] !== $href && ($m['jumlah'] ?? 1) > 0,
              'text-slate-500 hover:bg-krem focus-visible:ring-nthmain' => $m['href'] !== $href && ($m['jumlah'] ?? 1) === 0,
            ])>
            {{ $m['title'] }}
            @isset($m['jumlah'])
              <span @class(['ml-1.5 rounded-full px-1.5 text-xs tabular-nums', 'bg-white/20' => $m['href'] === $href, 'bg-krem text-slate-600' => $m['href'] !== $href])>{{ $m['jumlah'] }}<span class="sr-only"> lokasi</span></span>
            @endisset
          </a>
        </li>
      @endforeach
    </ul>
    </div>
  </nav>
  @endif

  <div @class(['container', 'pt-12 lg:pt-16' => ! $ringkas, 'pt-8 lg:pt-12' => $ringkas, 'pb-16 lg:pb-24' => ! $portalAplikasi])>
    {{ $slot }}

    @if ($tetangga && ($sebelum || $berikut))
      <nav aria-label="Halaman profil lainnya" @class(['mt-12 grid gap-3 sm:grid-cols-2 lg:mt-16', 'mx-auto max-w-3xl' => $sempit])>
        @if ($sebelum)
          <a href="{{ $sebelum['href'] }}" wire:navigate rel="prev" class="{{ $kelasTetangga }}">
            <span class="{{ $kelasPanah }}"><x-ikon name="arrow-left" class="size-4" /></span>
            <span class="min-w-0">
              <span class="block text-xs text-slate-500">Sebelumnya</span>
              <span class="block truncate font-semibold">{{ $sebelum['title'] }}</span>
            </span>
          </a>
        @endif
        @if ($berikut)
          <a href="{{ $berikut['href'] }}" wire:navigate rel="next" class="{{ $kelasTetangga }} justify-end text-right sm:col-start-2">
            <span class="min-w-0">
              <span class="block text-xs text-slate-500">Berikutnya</span>
              <span class="block truncate font-semibold">{{ $berikut['title'] }}</span>
            </span>
            <span class="{{ $kelasPanah }}"><x-ikon name="arrow-right" class="size-4" /></span>
          </a>
        @endif
      </nav>
    @endif
  </div>

  @if ($portalAplikasi)
    <div class="pt-16 lg:pt-24">
      <x-beranda.aplikasi ringkas />
    </div>
  @endif
</div>
