{{--
  Layout semua halaman error (errors::minimal), mengikuti hero beranda: ilustrasi Teluk Kendari senja dengan tirai gelap,
  bilah navy berbentuk pil, judul putih beraksen serif miring, tombol pil, dan kartu kaca jalan pintas.

  Sengaja mandiri: CSS sebaris, tanpa @vite, Livewire, Alpine, atau kueri database. Halaman error harus tetap tampil
  justru saat yang rusak adalah database atau bundel aset, juga saat mode pemeliharaan
  (php artisan down --render="errors::503", tanpa $exception). Font dan gambar berupa berkas statis di public/.

  Bagian (section) yang dibaca:
  - title       judul tab
  - code        kode HTTP, tampil di lencana
  - judul       judul besar; kata/frasa aksen dibungkus <span class="aksen">
  - message     pengganti judul untuk view error bawaan Laravel yang belum punya salinan di folder ini
  - keterangan  paragraf penjelasan
  - ekstra      isi tambahan di bawah keterangan (misalnya pencarian berita di 404)
  - lencana     pengganti isi lencana "Kode kesalahan ..." (halaman non-error, mis. impor-berhasil.blade.php)
  - tombol      pengganti tombol aksi bawaan
  - gaya        CSS tambahan halaman (disisipkan di akhir <style>)
  Data dari @extends('errors::minimal', [...]):
  - aksi        'kembali' (bawaan) | 'muat-ulang' | 'pemeliharaan' | 'buka-ulang'
  - tautanCepat true (bawaan) menampilkan kartu kaca Agenda, Pengumuman, PPID; false untuk galat server.
--}}
@php
  $aksi ??= 'kembali';
  $tautanCepat ??= true;

  // "Halaman sebelumnya" hanya bila pengunjung datang dari halaman lain di portal ini.
  $rujukan = request()->headers->get('referer');
  $sebelumnya = $rujukan && parse_url($rujukan, PHP_URL_HOST) === request()->getHost() && $rujukan !== request()->fullUrl()
    ? $rujukan
    : null;

  // Retry-After (429 dari throttle, 503 dari php artisan down --retry): dalam detik.
  $tunggu = isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? null) : null;
  $tungguTeks = is_numeric($tunggu) && $tunggu > 0
    ? ($tunggu < 60 ? (int) $tunggu . ' detik' : (int) ceil($tunggu / 60) . ' menit')
    : null;

  $pintas = [
    ['href' => '/event/agenda', 'ikon' => 'calendar-days', 'warna' => 'var(--nthmain)', 'judul' => 'Agenda kota', 'isi' => 'Kegiatan Pemerintah Kota Kendari hari ini dan yang akan datang.', 'aksi' => 'Lihat agenda'],
    ['href' => '/event/pengumuman', 'ikon' => 'megaphone', 'warna' => 'var(--darurat)', 'judul' => 'Pengumuman', 'isi' => 'Pengumuman resmi terbaru dari Pemerintah Kota Kendari.', 'aksi' => 'Lihat pengumuman'],
    ['href' => '/ppid', 'ikon' => 'landmark', 'warna' => 'var(--main)', 'judul' => 'Layanan PPID', 'isi' => 'Minta informasi atau dokumen publik secara daring.', 'aksi' => 'Buka PPID'],
  ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#173454">

  <title>@yield('title') | Portal Resmi Pemerintah Daerah Kota Kendari</title>

  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
  <link rel="preload" href="{{ asset('fonts/exo-2/exo-2-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="{{ asset('fonts/instrument-serif/instrument-serif-latin-italic.woff2') }}" as="font" type="font/woff2" crossorigin>

  <style>
    @font-face {
      font-family: "Exo 2";
      font-style: normal;
      font-weight: 100 900;
      font-display: swap;
      src: url("{{ asset('fonts/exo-2/exo-2-latin.woff2') }}") format("woff2");
      unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
    }
    @font-face {
      font-family: "Exo 2";
      font-style: normal;
      font-weight: 100 900;
      font-display: swap;
      src: url("{{ asset('fonts/exo-2/exo-2-latin-ext.woff2') }}") format("woff2");
      unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF;
    }
    @font-face {
      font-family: "Instrument Serif";
      font-style: italic;
      font-weight: 400;
      font-display: swap;
      src: url("{{ asset('fonts/instrument-serif/instrument-serif-latin-italic.woff2') }}") format("woff2");
      unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
    }

    /* Token beranda (tailwind.config.js): navy main/nthmain, krem, tinta, merah darurat 112. */
    :root {
      --main: #173454;
      --nthmain: #1A5590;
      --krem: #F5F3EE;
      --tinta: #14161B;
      --darurat: #E0393B;
      --slate-500: #64748B;
      --slate-600: #475569;
    }

    *, *::before, *::after { box-sizing: border-box; }
    html { -webkit-text-size-adjust: 100%; }
    body {
      margin: 0;
      background: var(--tinta);
      color: #fff;
      font-family: "Exo 2", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      font-size: 1rem;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }
    a { color: inherit; text-decoration: none; text-underline-offset: 0.2em; }
    img, svg { display: block; }
    button { font: inherit; cursor: pointer; }
    p { margin: 0; }
    :focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
    ::selection { background: rgb(26 85 144 / 0.35); }
    .sr-only {
      position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
      overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
    }

    /* Layar penuh seperti hero beranda: ilustrasi + tirai gelap atas-bawah. */
    .layar {
      position: relative;
      isolation: isolate;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      min-height: 100svh;
      overflow: hidden;
    }
    .layar-foto {
      position: absolute; inset: 0; z-index: -2;
      width: 100%; height: 100%;
      object-fit: cover; object-position: center;
    }
    .layar-tirai {
      position: absolute; inset: 0; z-index: -1;
      background: linear-gradient(to bottom, rgb(0 0 0 / 0.65), rgb(0 0 0 / 0.4) 50%, rgb(0 0 0 / 0.75));
    }

    /* Bilah atas: pil navy tembus pandang seperti navbar beranda (tanpa menu, karena menu memerlukan database). */
    .bilah { padding: 12px 12px 0; }
    .bilah-isi {
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      max-width: 1580px; height: 56px; margin: 0 auto; padding: 0 8px 0 16px;
      border-radius: 9999px;
      background: rgb(23 52 84 / 0.45);
      box-shadow: 0 0 0 1px rgb(255 255 255 / 0.1);
      -webkit-backdrop-filter: blur(12px);
      backdrop-filter: blur(12px);
    }
    .bilah-logo img { width: 144px; height: auto; }
    .pil-darurat {
      display: inline-flex; align-items: center; gap: 6px;
      height: 40px; padding: 0 14px;
      border-radius: 9999px;
      background: var(--darurat);
      font-size: 0.875rem; font-weight: 600;
      transition: filter 0.15s;
    }
    .pil-darurat:hover { filter: brightness(1.1); }
    .pil-darurat svg { width: 16px; height: 16px; }

    /* Isi tengah. */
    .isi {
      flex: 1;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      width: 100%; max-width: 64rem; margin: 0 auto; padding: 56px 16px 40px;
      text-align: center;
    }
    .lencana {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 4px 4px 4px 14px;
      border-radius: 9999px;
      background: rgb(0 0 0 / 0.3);
      box-shadow: 0 0 0 1px rgb(255 255 255 / 0.2);
      -webkit-backdrop-filter: blur(8px);
      backdrop-filter: blur(8px);
      font-size: 0.8125rem; font-weight: 500;
      color: rgb(255 255 255 / 0.9);
    }
    .lencana-kode {
      display: inline-flex; align-items: center;
      height: 24px; padding: 0 10px;
      border-radius: 9999px;
      background: #fff; color: var(--main);
      font-weight: 700; font-variant-numeric: tabular-nums;
    }
    .judul {
      max-width: 56rem; margin: 20px 0 0;
      font-size: 2.1rem; font-weight: 600; line-height: 1.05; letter-spacing: -0.025em;
      text-wrap: balance;
      text-shadow: 0 2px 28px rgb(0 0 0 / 0.45);
      animation: muncul 0.8s ease-out both;
    }
    .aksen { font-family: "Instrument Serif", Georgia, serif; font-style: italic; font-weight: 400; letter-spacing: 0; }
    .keterangan {
      max-width: 42rem; margin-top: 16px;
      font-size: 0.875rem; font-weight: 500; line-height: 1.625;
      color: rgb(255 255 255 / 0.95);
      text-shadow: 0 1px 2px rgb(0 0 0 / 0.65), 0 2px 16px rgb(0 0 0 / 0.55);
    }
    .catatan {
      display: inline-flex; align-items: center; gap: 6px;
      margin-top: 14px; padding: 4px 12px;
      border-radius: 9999px;
      background: rgb(0 0 0 / 0.3);
      box-shadow: 0 0 0 1px rgb(255 255 255 / 0.2);
      font-size: 0.8125rem; font-weight: 500; font-variant-numeric: tabular-nums;
    }
    .catatan svg { width: 14px; height: 14px; }

    /* Pencarian berita (404), sama dengan form di hero beranda. */
    .cari {
      display: flex; align-items: center;
      width: 100%; max-width: 36rem; height: 56px; margin-top: 28px; padding: 0 6px 0 20px;
      border-radius: 9999px;
      background: #fff; color: var(--tinta);
      box-shadow: 0 16px 40px -18px rgb(0 0 0 / 0.6);
    }
    .cari:focus-within { outline: 2px solid #fff; outline-offset: 2px; }
    .cari .ikon-cari { width: 20px; height: 20px; flex-shrink: 0; color: var(--slate-500); }
    .cari input {
      flex: 1; min-width: 0; height: 100%; padding: 0 12px;
      border: 0; background: transparent;
      font: inherit; font-size: 1rem; color: var(--tinta);
      outline: none;
      -webkit-appearance: none; appearance: none;
    }
    .cari input::placeholder { color: var(--slate-500); opacity: 1; }
    .cari button {
      display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0;
      height: 44px; padding: 0 20px;
      border: 0; border-radius: 9999px;
      background: var(--main); color: #fff;
      font-size: 0.875rem; font-weight: 600;
      transition: background-color 0.15s;
    }
    .cari button:hover { background: var(--nthmain); }
    .cari button svg { width: 14px; height: 14px; }
    .cari-catatan {
      margin-top: 10px;
      font-size: 0.75rem; font-weight: 500;
      color: rgb(255 255 255 / 0.9);
      text-shadow: 0 1px 2px rgb(0 0 0 / 0.75), 0 1px 10px rgb(0 0 0 / 0.6);
    }

    /* Tombol pil seperti ajakan penutup beranda. */
    .aksi { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 28px; }
    .tombol {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      min-height: 48px; padding: 0 24px;
      border: 0; border-radius: 9999px;
      font-size: 0.875rem; font-weight: 600;
      transition: background-color 0.15s;
    }
    .tombol svg { width: 16px; height: 16px; }
    .tombol-utama { background: #fff; color: var(--main); }
    .tombol-utama:hover { background: var(--krem); }
    .tombol-kaca {
      background: transparent; color: #fff;
      box-shadow: 0 0 0 1px rgb(255 255 255 / 0.35);
      -webkit-backdrop-filter: blur(8px);
      backdrop-filter: blur(8px);
    }
    .tombol-kaca:hover { background: rgb(255 255 255 / 0.1); }

    /* Kartu kaca jalan pintas, seperti kartu "Hari ini di Kendari" di hero beranda.
       Ponsel: satu baris geser menyamping; tablet ke atas: tiga kolom. */
    .pintas { padding: 8px 0 24px; }
    .pintas ul {
      display: grid; grid-auto-flow: column; grid-auto-columns: 85%; gap: 12px;
      margin: 0; padding: 0 16px 4px;
      list-style: none;
      overflow-x: auto;
      scroll-snap-type: x mandatory;
      scrollbar-width: none;
    }
    .pintas ul::-webkit-scrollbar { display: none; }
    .pintas li { scroll-snap-align: center; }
    .kaca {
      display: flex; flex-direction: column; height: 100%;
      padding: 20px;
      border-radius: 24px;
      background: rgb(255 255 255 / 0.85);
      color: var(--tinta);
      box-shadow: 0 20px 50px -24px rgb(0 0 0 / 0.55), 0 0 0 1px rgb(255 255 255 / 0.6);
      -webkit-backdrop-filter: blur(12px);
      backdrop-filter: blur(12px);
      transition: background-color 0.15s;
    }
    .kaca:hover { background: rgb(255 255 255 / 0.95); }
    .kaca-kepala { display: flex; align-items: center; gap: 12px; }
    .kaca-ikon {
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
      width: 40px; height: 40px;
      border-radius: 16px;
      color: #fff;
    }
    .kaca-ikon svg { width: 20px; height: 20px; }
    .kaca-judul { font-size: 0.875rem; font-weight: 600; }
    .kaca-isi { margin-top: 12px; font-size: 0.875rem; line-height: 1.375; color: var(--slate-600); }
    .kaca-tautan {
      display: inline-flex; align-items: center; gap: 4px;
      min-height: 40px; margin-top: auto; padding-top: 8px;
      font-size: 0.875rem; font-weight: 600;
      color: var(--nthmain);
    }
    .kaca-tautan svg { width: 16px; height: 16px; }
    .kaca:hover .kaca-tautan { text-decoration: underline; }

    .kaki { padding: 0 16px 20px; text-align: center; font-size: 0.75rem; color: rgb(255 255 255 / 0.6); }
    .kaki a:hover { text-decoration: underline; }

    @keyframes muncul {
      from { opacity: 0; transform: translateY(6px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (min-width: 600px) {
      .pintas ul { grid-auto-columns: 60%; }
    }
    @media (min-width: 900px) {
      .judul { font-size: 3.25rem; }
      .pintas ul {
        grid-auto-flow: row; grid-template-columns: repeat(3, minmax(0, 1fr));
        max-width: 64rem; margin: 0 auto; overflow: visible;
      }
    }
    @media (min-width: 1200px) {
      .bilah { padding: 16px 24px 0; }
      .bilah-isi { height: 64px; padding-left: 20px; }
      .isi { padding-top: 48px; padding-bottom: 32px; }
      .judul { margin-top: 28px; font-size: 4.25rem; }
      .keterangan { margin-top: 24px; font-size: 1rem; }
      .cari { margin-top: 36px; }
      .aksi { margin-top: 36px; }
      .pintas { padding-bottom: 32px; }
      .pintas ul { width: min(64rem, calc(100% - 12rem)); padding: 0; }
      .kaki { font-size: 0.875rem; }
    }
    @media (min-width: 1400px) {
      .bilah-logo img { width: 192px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation: none !important; transition: none !important; }
    }

    @yield('gaya')
  </style>
</head>

<body>
  <div class="layar">
    <img src="{{ asset('img/login/admin-1600.webp') }}"
      srcset="{{ asset('img/login/admin-828.webp') }} 828w, {{ asset('img/login/admin-1600.webp') }} 1600w"
      sizes="100vw" alt="" fetchpriority="high" class="layar-foto">
    <div class="layar-tirai" aria-hidden="true"></div>

    <header class="bilah">
      <div class="bilah-isi">
        <a href="{{ url('/') }}" class="bilah-logo" aria-label="Beranda kendarikota.go.id">
          <img src="{{ asset('img/logo.svg') }}" alt="" width="476" height="86">
        </a>
        {{-- 112: nomor tanggap darurat nasional (bebas pulsa), sama dengan navbar beranda. --}}
        <a href="tel:112" class="pil-darurat" aria-label="Panggilan darurat 112">
          <x-ikon name="phone" /> 112
        </a>
      </div>
    </header>

    <main class="isi">
      <p class="lencana">
        @hasSection('lencana')
          @yield('lencana')
        @else
          Kode kesalahan <span class="lencana-kode">@yield('code')</span>
        @endif
      </p>

      <h1 class="judul">
        @hasSection('judul')
          @yield('judul')
        @else
          @yield('message')
        @endif
      </h1>

      @hasSection('keterangan')
        <p class="keterangan">@yield('keterangan')</p>
      @endif

      @if ($tungguTeks)
        <p class="catatan"><x-ikon name="clock" /> Perkiraan waktu tunggu: sekitar {{ $tungguTeks }}</p>
      @endif

      @yield('ekstra')

      <div class="aksi">
        @hasSection('tombol')
          @yield('tombol')
        @elseif ($aksi === 'muat-ulang' || $aksi === 'pemeliharaan')
          <button type="button" class="tombol tombol-utama" onclick="location.reload()">
            <x-ikon name="rotate-ccw" /> Muat ulang halaman
          </button>
          @if ($aksi === 'muat-ulang')
            <a href="{{ url('/') }}" class="tombol tombol-kaca">Kembali ke beranda</a>
          @endif
        @elseif ($aksi === 'buka-ulang' && $sebelumnya)
          {{-- 419: membuka ulang halaman formulir lewat GET memberi token CSRF baru. --}}
          <a href="{{ $sebelumnya }}" class="tombol tombol-utama">
            <x-ikon name="refresh-ccw" /> Buka ulang halaman
          </a>
          <a href="{{ url('/') }}" class="tombol tombol-kaca">Kembali ke beranda</a>
        @else
          <a href="{{ url('/') }}" class="tombol tombol-utama">
            Kembali ke beranda <x-ikon name="arrow-right" />
          </a>
          @if ($sebelumnya)
            <a href="{{ $sebelumnya }}" class="tombol tombol-kaca">
              <x-ikon name="arrow-left" /> Halaman sebelumnya
            </a>
          @endif
        @endif
      </div>
    </main>

    @if ($tautanCepat)
      <nav class="pintas" aria-label="Halaman lain yang bisa dibuka">
        <ul>
          @foreach ($pintas as $item)
            <li>
              <a href="{{ url($item['href']) }}" class="kaca">
                <span class="kaca-kepala">
                  <span class="kaca-ikon" style="background: {{ $item['warna'] }}"><x-ikon :name="$item['ikon']" /></span>
                  <span class="kaca-judul">{{ $item['judul'] }}</span>
                </span>
                <span class="kaca-isi">{{ $item['isi'] }}</span>
                <span class="kaca-tautan">{{ $item['aksi'] }} <x-ikon name="arrow-right" /></span>
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
    @endif

    <footer class="kaki">
      Hak cipta &copy; {{ date('Y') }} <a href="{{ url('/') }}">Diskominfo</a> Kota Kendari.
    </footer>
  </div>
  <x-mode-lokal />
</body>

</html>
