@props(['title' => null, 'description' => null, 'image' => null, 'canonical' => null])
@use('Illuminate\Support\Str')

@php
  $situs = 'Portal Resmi Pemerintah Daerah Kota Kendari';
  // Judul yang sudah menyebut "Kendari" tidak ditambah nama situs lagi, supaya judul di hasil pencarian tetap pendek
  // dan "Kota Kendari" tidak tertulis dua kali.
  $judul = $title ? (Str::contains($title, 'Kendari', true) ? $title : "$title | $situs") : $situs;
  // Deskripsi bisa berasal dari isian admin (HTML, baris baru); mesin pencari hanya menampilkan sekitar 160 karakter.
  $deskripsi = Str::limit(Str::squish(strip_tags(html_entity_decode((string) $description, ENT_QUOTES | ENT_HTML5))), 160)
    ?: 'Portal resmi Pemerintah Kota Kendari, Sulawesi Tenggara: profil daerah, agenda, pengumuman, layanan publik, PPID, laporan keuangan, dan data Kota Kendari.';
  $gambar = $image ?: asset('img/kdi-logo.png');
  // Alamat kanonik: halaman yang bisa dibuka lewat beberapa alamat mengirim alamat bakunya lewat layoutData(['canonical' => ...]).
  $kanonik = $canonical ?: url()->current();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="google-site-verification" content="Gas7tAzgL-UWbYJgFzXaDPZF7p88n0drTsI0P2jGd2c" />

  <title>{{ $judul }}</title>
  <meta name="description" content="{{ $deskripsi }}">
  <meta name="keywords" content="kota kendari, kendarikota, kendarikota.go.id, kendarikota go id, pemerintah kota kendari">
  {{-- Situs publik boleh diindeks dan tautannya diikuti; panel admin memakai noindex, nofollow (layouts/admin*.blade.php). --}}
  <meta name="robots" content="index, follow, max-image-preview:large">

  <meta property="og:site_name" content="{{ $situs }}">
  <meta property="og:locale" content="id_ID">
  <meta property="og:title" content="{{ $judul }}">
  <meta property="og:description" content="{{ $deskripsi }}">
  <meta property="og:image" content="{{ $gambar }}">
  <meta property="og:image:alt" content="{{ $title ?: $situs }}">
  <meta property="og:url" content="{{ $kanonik }}">
  <meta property="og:type" content="website">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $judul }}">
  <meta name="twitter:description" content="{{ $deskripsi }}">
  <meta name="twitter:image" content="{{ $gambar }}">

  <link rel="canonical" href="{{ $kanonik }}" />
  <link rel="sitemap" type="application/xml" href="{{ url('/sitemap.xml') }}" />

  @if (request()->is('/'))
    {{-- Data terstruktur (schema.org) di beranda: identitas situs dan Pemerintah Kota Kendari untuk panel info mesin pencari.
         Alamat, telepon, dan media sosial dari Pengaturan admin, sama dengan yang tampil di footer. --}}
    @php
      $portal = app(\App\Support\PortalData::class);
      $beranda = url('/');
      // Isian admin bisa berawalan label ("Alamat : Jl. ...") atau sekadar "-"; yang kosong/tanpa isi tidak dicantumkan.
      $alamat = Str::of((string) $portal->setelan('alamat'))->replaceMatches('/^\s*alamat\s*:\s*/i', '')->trim(' -')->toString();
      $telepon = preg_match('/\d/', (string) $portal->setelan('no_hp_dinas')) ? $portal->setelan('no_hp_dinas') : null;
      $organisasi = array_filter([
        '@type' => 'GovernmentOrganization',
        '@id' => "$beranda/#organisasi",
        'name' => 'Pemerintah Kota Kendari',
        'url' => $beranda,
        'logo' => asset('img/kdi-logo.png'),
        'address' => $alamat ? ['@type' => 'PostalAddress', 'streetAddress' => $alamat, 'addressLocality' => 'Kendari', 'addressRegion' => 'Sulawesi Tenggara', 'addressCountry' => 'ID'] : null,
        'telephone' => $telepon,
        'email' => $portal->adminEmail(),
        'sameAs' => collect(['fb', 'ig', 'yt'])->map(fn ($s) => $portal->setelan($s))->filter(fn ($u) => Str::startsWith((string) $u, 'http'))->values()->all() ?: null,
      ]);
      $dataTerstruktur = [
        '@context' => 'https://schema.org',
        '@graph' => [
          ['@type' => 'WebSite', '@id' => "$beranda/#situs", 'name' => $situs, 'url' => $beranda, 'inLanguage' => 'id-ID', 'publisher' => ['@id' => "$beranda/#organisasi"]],
          $organisasi,
        ],
      ];
    @endphp
    <script type="application/ld+json">{!! json_encode($dataTerstruktur, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
  @endif
  {{-- Favicon kecil (3 KB); kdi-logo.png 220 KB tetap dipakai untuk og:image. --}}
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}" />
  <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}" />
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin />
  @if (request()->is('/'))
    {{-- Aksen serif judul hero beranda; halaman lain memakainya di footer saja, jadi tidak perlu dipreload. --}}
    <link rel="preload" href="/fonts/instrument-serif/instrument-serif-latin-italic.woff2" as="font" type="font/woff2" crossorigin />
  @endif

  {{-- Pilihan panel Aksesibilitas dipasang ke <html> sebelum halaman dilukis supaya tidak berkedip.
       Dipanggil lagi oleh resources/js/app.js saat pilihan berubah dan setiap kali wire:navigate menukar halaman. --}}
  <script>
    window.terapkanAksesibilitas = () => {
      const akar = document.documentElement;
      try {
        const a = JSON.parse(localStorage.getItem('aksesibilitas') || '{}') || {};
        ['kontras', 'abu', 'renggang', 'sorot-tautan', 'henti-animasi', 'baca-klik']
          .forEach((k) => akar.toggleAttribute('data-' + k, Boolean(a[k])));
        akar.style.fontSize = a.skala && a.skala !== 100 ? a.skala + '%' : '';
      } catch {}
    };
    terapkanAksesibilitas();
    addEventListener('pageshow', (e) => e.persisted && terapkanAksesibilitas());
  </script>

  {{-- Bahasa Inggris aktif (kuki "googtrans" = /id/en, lihat Alpine "terjemah" di resources/js/app.js): skrip Google
       Translate dimuat di sini, sejajar dengan unduhan halaman, bukan menunggu bundel JS. Selama Google belum
       menerjemahkan, isi halaman disembunyikan (hanya bilah progres di atas) supaya teks Indonesia tidak sempat tampil.
       Halaman muncul begitu judul <h1> sudah berisi teks terjemahan (Google membungkusnya dengan <font>; kelas
       "translated-ltr" saja belum cukup karena dipasang sebelum teks diganti), atau paling lambat 5 detik. --}}
  <style>
    html.gt-tunggu body { opacity: 0; }
    html.gt-buka body { transition: opacity 0.15s ease-out; }
    html.gt-tunggu::before {
      content: ""; position: fixed; inset: 0 0 auto; z-index: 2147483647; height: 3px;
      background: linear-gradient(90deg, transparent, #2299dd, transparent) no-repeat;
      background-size: 40% 100%; animation: gt-bilah 1.1s ease-in-out infinite;
    }
    @keyframes gt-bilah { from { background-position: -60% 0; } to { background-position: 160% 0; } }
    @media (prefers-reduced-motion: reduce) { html.gt-tunggu::before { animation: none; background: #2299dd; opacity: 0.6; } }
  </style>
  <script>
    (() => {
      if (!/(?:^|;\s*)googtrans=[^;]*\/en(?:;|$)/.test(document.cookie)) return;
      const akar = document.documentElement;
      akar.classList.add('gt-tunggu');
      let periksa;
      const tampil = () => {
        clearInterval(periksa);
        clearTimeout(cadangan);
        akar.classList.add('gt-buka');
        akar.classList.remove('gt-tunggu');
      };
      const cadangan = setTimeout(tampil, 5000);
      periksa = setInterval(() => {
        if (!akar.classList.contains('translated-ltr')) return;
        const judul = document.querySelector('h1');
        if (judul ? judul.querySelector('font') : document.querySelector('body font')) requestAnimationFrame(tampil);
      }, 40);

      window.__terjemahAwal = new Promise((selesai, gagal) => {
        window.googleTranslateElementInit = () => {
          const pasang = () => {
            new google.translate.TranslateElement({ pageLanguage: 'id', includedLanguages: 'en,id', autoDisplay: false }, 'google_translate_element');
            selesai();
          };
          document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', pasang, { once: true }) : pasang();
        };
        const skrip = document.createElement('script');
        skrip.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        skrip.async = true;
        skrip.onerror = () => { tampil(); gagal(new Error('Google Translate tidak dapat dimuat')); };
        document.head.appendChild(skrip);
      });
      window.__terjemahAwal.catch(() => {});
    })();
  </script>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @livewireStyles

  {{-- Google tag (gtag.js). Antrean gtag() langsung ada (waktu kunjungan dicatat sejak awal dan event dari halaman tidak
       hilang), tetapi skripnya (±180 KB, ±300 ms kerja CPU di ponsel) baru diunduh begitu pengunjung berinteraksi
       (sentuh, gulir, klik, ketik), atau paling lambat ±5 detik setelah halaman selesai dimuat saat peramban senggang,
       supaya tidak berebut jaringan dan CPU dengan isi halaman selama halaman disiapkan. Konsekuensinya: kunjungan yang
       ditutup dalam beberapa detik tanpa interaksi apa pun tidak tercatat. Penanda di window mencegah skrip dimuat dua kali
       bila wire:navigate menjalankan ulang blok ini. --}}
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', 'G-CS7XK655WV');
    (() => {
      const interaksi = ['pointerdown', 'keydown', 'scroll', 'touchstart'];
      const muat = () => {
        interaksi.forEach((e) => removeEventListener(e, muat));
        if (window.__gtagDimuat) return;
        window.__gtagDimuat = true;
        const skrip = document.createElement('script');
        skrip.async = true;
        skrip.src = 'https://www.googletagmanager.com/gtag/js?id=G-CS7XK655WV';
        document.head.appendChild(skrip);
      };
      const nanti = () => setTimeout(() => (window.requestIdleCallback ? requestIdleCallback(muat, { timeout: 2000 }) : muat()), 5000);
      document.readyState === 'complete' ? nanti() : addEventListener('load', nanti, { once: true });
      interaksi.forEach((e) => addEventListener(e, muat, { once: true, passive: true }));
    })();
  </script>
  @stack('head')
</head>

<body class="antialiased">
  <x-public.navbar />

  <main>{{ $slot }}</main>

  <x-public.footer />
  <x-public.alat-bantu />
  <x-public.kembali-ke-atas />

  {{-- Wadah widget Google Translate (tersembunyi); pemilihnya ada di navbar (components/public/pilih-bahasa). --}}
  <div id="google_translate_element" hidden></div>

  <x-mode-lokal />

  @livewireScriptConfig
</body>

</html>
