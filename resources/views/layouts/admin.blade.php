{{-- Kerangka keempat panel admin: kolom navy (merek, menu, pengguna), topbar krem (remah, tema, lihat situs), isi.
     Panel aktif dan menunya dari App\Admin\Panel; gaya di resources/css/admin.css. Halaman boleh mengirim layoutData
     `menuAktif` (nama rute, mis. 'admin.jabatan') supaya menu itu yang ditandai aktif, bukan menu rute halaman ini. --}}
@php
  $panel = \App\Admin\Panel::aktif() ?? \App\Admin\Panel::dari('admin');
  $pengguna = auth()->user();
  $menu = $panel->menu($pengguna);
  $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
  $peran = \App\Admin\Panel::labelPeran($pengguna->role);
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="terang">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ isset($title) && $title ? "$title - " : '' }}{{ $panel->nama }} Kendari</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  <script>
    // Tema dipasang sebelum halaman dilukis supaya tidak berkedip. Pilihan "gelap" dari panel Filament lama ikut dibawa.
    try {
      let tema = localStorage.getItem('kdi:admin-tema');
      if (!tema && localStorage.getItem('filament:theme:mode') === 'dark') {
        tema = 'gelap';
        localStorage.setItem('kdi:admin-tema', tema);
      }
      document.documentElement.dataset.tema = tema === 'gelap' ? 'gelap' : 'terang';
    } catch (e) {}
  </script>
  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @livewireStyles
</head>

<body class="adm">
  <a class="adm-lompat" href="#konten">Langsung ke konten</a>

  <div class="adm-kerangka" x-data="{ menu: false }" x-kembali-tutup="menu" x-on:keydown.escape.window="menu = false">
    <aside id="menu-admin" class="adm-sisi" x-bind:class="{ 'terbuka': menu }" aria-label="Menu {{ $panel->nama }}">
      <div class="adm-sisi__merek">
        <x-admin.merek :panel="$panel" />
        <button type="button" class="adm-tombol-ikon adm-sisi__tutup" x-on:click="menu = false" aria-label="Tutup menu">
          <x-ikon name="x" />
        </button>
      </div>

      <nav class="adm-nav" aria-label="Menu utama" x-data="gulirMenu" x-on:scroll.debounce.100ms="simpan">
        @foreach ($menu as $grup => $item)
          <div class="adm-nav__grup">
            @if ($grup !== '')
              <p class="adm-nav__judul">{{ $grup }}</p>
            @endif
            <ul>
              @foreach ($item as $i)
                @php($aktif = isset($menuAktif) ? \Illuminate\Support\Str::is($i['aktif'], $menuAktif) : request()->routeIs($i['aktif']))
                <li>
                  <a href="{{ $i['rute'] }}" wire:navigate @class(['adm-nav__tautan', 'aktif' => $aktif]) @if ($aktif) aria-current="page" @endif>
                    <x-ikon :name="$i['ikon']" />
                    <span>{{ $i['label'] }}</span>
                    @isset($i['lencana'])
                      <span class="adm-nav__lencana" aria-label="{{ $i['lencana'] }} data">{{ $i['lencana'] > 99 ? '99+' : $i['lencana'] }}</span>
                    @endisset
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @endforeach
      </nav>

      <div class="adm-sisi__kaki">
        <div class="adm-pengguna">
          <span class="adm-pengguna__inisial" aria-hidden="true">{{ $inisial }}</span>
          <span class="adm-pengguna__teks">
            <strong>{{ $pengguna->name }}</strong>
            <small>{{ $peran }}</small>
          </span>
        </div>
        <form method="POST" action="{{ $panel->rute('logout') }}">
          @csrf
          <button type="submit" class="adm-nav__tautan">
            <x-ikon name="log-out" />
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="adm-tirai" x-show="menu" x-on:click="menu = false" x-cloak></div>

    <div class="adm-utama">
      <header class="adm-atas">
        <button type="button" class="adm-tombol-ikon adm-atas__menu" x-on:click="menu = true" aria-controls="menu-admin" x-bind:aria-expanded="menu" aria-label="Buka menu">
          <x-ikon name="menu" />
        </button>
        <span class="adm-atas__merek"><x-admin.merek :panel="$panel" /></span>

        <nav class="adm-remah" aria-label="Remah">
          <a href="{{ $panel->rute('dasbor') }}" wire:navigate>{{ $panel->nama }}</a>
          @if (isset($title) && $title && $title !== 'Dasbor')
            <x-ikon name="chevron-right" />
            <strong>{{ $title }}</strong>
          @endif
        </nav>

        <div class="adm-atas__aksi">
          <button type="button" class="adm-tombol-ikon" x-data="temaAdmin" x-on:click="ganti()"
            x-bind:aria-label="gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'" x-bind:title="gelap ? 'Tema terang' : 'Tema gelap'" aria-label="Ganti tema">
            <span x-show="!gelap"><x-ikon name="moon" /></span>
            <span x-show="gelap" x-cloak><x-ikon name="sun" /></span>
          </button>
          <a href="{{ url('/') }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-atas__situs" aria-label="Lihat situs (tab baru)">
            <x-ikon name="external-link" />
            <span>Lihat situs</span>
          </a>
        </div>
      </header>

      <main id="konten" class="adm-isi">
        {{ $slot }}
      </main>
    </div>
  </div>

  <div class="adm-toast-wadah" x-data="toastAdmin(@js(session('toast')))" x-on:toast.window="tambah($event.detail)" aria-live="polite">
    <template x-for="t in daftar" x-bind:key="t.id">
      <div class="adm-toast adm-toast-masuk" x-bind:class="{ 'adm-toast--galat': t.jenis === 'galat' }" role="status">
        <span x-show="t.jenis !== 'galat'"><x-ikon name="circle-check" /></span>
        <span x-show="t.jenis === 'galat'"><x-ikon name="circle-alert" /></span>
        <span x-text="t.pesan"></span>
        <button type="button" x-on:click="tutup(t.id)" aria-label="Tutup notifikasi"><x-ikon name="x" /></button>
      </div>
    </template>
  </div>

  <x-mode-lokal />
  @livewireScriptConfig
</body>

</html>
