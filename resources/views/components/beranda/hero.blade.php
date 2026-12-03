@props(['slider', 'hariIni', 'agenda' => null, 'pengumuman' => null])

@php
  // Slide yang berkasnya benar-benar ada (database impor bisa merujuk berkas yang tidak tersalin); kosong = satu slide default.
  $gambarSlide = $slider->filter(fn ($s) => \App\Support\Gambar::ada($s->image))->map(fn ($s) => asset('storage/' . $s->image))->values();
  if ($gambarSlide->isEmpty()) {
    $gambarSlide = collect([\App\Support\Gambar::bawaan('slider')]);
  }
  $jumlahSlide = $gambarSlide->count();
  // Agenda: terdekat mulai hari ini, atau yang terakhir tercatat bila belum ada (Beranda.php). Tahun ikut tampil bila
  // bukan tahun ini, supaya agenda/pengumuman lama tidak terbaca sebagai yang baru.
  $agendaPertama = $agenda;
  $pengumumanPertama = $pengumuman;
  $tanggalAgenda = $agendaPertama ? \Illuminate\Support\Carbon::parse($agendaPertama->tanggal)->locale('id') : null;
  $agendaLewat = $tanggalAgenda && $tanggalAgenda->lt($hariIni->copy()->startOfDay());
  $tanggalPengumuman = $pengumumanPertama ? \Illuminate\Support\Carbon::parse($pengumumanPertama->tanggal)->locale('id') : null;
  $kelasKaca = 'rounded-3xl bg-white/85 p-5 text-tinta shadow-[0_20px_50px_-24px_rgb(0_0_0/0.55)] ring-1 ring-white/60 backdrop-blur-md';
@endphp

{{-- Hero beranda (gaya remake): foto kota penuh, judul resmi dengan aksen serif, pencarian berita, penanda slide,
     lalu kartu kaca "hari ini" (agenda terdekat/terakhir, jam WITA, pengumuman terbaru menurut tanggal; data dari Beranda.php).
     Tingginya tinggi minimum, bukan tetap: saat teks diperbesar (panel Aksesibilitas) hero ikut memanjang.
     Di ponsel kartu kaca digeser menyamping supaya hero tidak terlalu panjang.
     Alpine "cuacaKendari" (app.js) dipasang di <section> karena tombol prakiraan (di kartu, di dalam kotak foto) dan
     panelnya (melayang di luar kotak foto) sama-sama memakai `buka`. z-10: panel melayang menutupi seksi sesudah hero. --}}
<section class="relative isolate z-10 bg-tinta" x-data="cuacaKendari">
  <div x-data="slider({ loop: true, effect: 'fade', speed: 1500, bertahap: true, autoplay: { delay: 5000, disableOnInteraction: true } })"
    class="relative flex min-h-[max(560px,min(88svh,760px))] flex-col lg:min-h-[max(680px,min(100svh,920px))]">
    {{-- Hanya slide pertama yang diunduh saat halaman dibuka; sisanya data-src (lihat muatBertahap di app.js). --}}
    <div x-ref="kontainer" class="swiper !absolute inset-0 size-full">
      <div class="swiper-wrapper">
        @foreach ($gambarSlide as $urlSlide)
          <div class="swiper-slide">
            <img @if ($loop->first) src="{{ $urlSlide }}" fetchpriority="high" @else data-src="{{ $urlSlide }}" @endif
              alt="" class="size-full object-cover object-center" />
          </div>
        @endforeach
      </div>
    </div>

    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-[2] bg-gradient-to-b from-black/65 via-black/40 to-black/75"></div>

    <div class="container relative z-[3] flex flex-1 flex-col items-center pt-28 text-center lg:pt-40">
      <h1 class="max-w-4xl text-balance text-[2.1rem] font-semibold leading-[1.05] tracking-tight text-white [text-shadow:0_2px_28px_rgb(0_0_0/0.45)] motion-safe:animate-muncul lg:text-[4.25rem]">
        Portal Resmi Pemerintah Daerah <span class="font-aksen font-normal italic">Kota Kendari.</span>
      </h1>
      <p class="mx-auto mt-4 max-w-2xl text-sm font-medium leading-relaxed text-white/95 [text-shadow:0_1px_2px_rgb(0_0_0/0.65),0_2px_16px_rgb(0_0_0/0.55)] lg:mt-6 lg:text-base">
        Kami siap untuk melayani masyarakat demi Terwujudnya Kota Kendari Tahun 2029 sebagai Kota Layak Huni yang Semakin
        Maju, Berdaya Saing, Adil, Sejahtera, dan Berkelanjutan.
      </p>

      {{-- Pencarian berita. Hasilnya di portal berita, jadi dikatakan terus terang. --}}
      <form x-data="cariBerita" x-on:submit.prevent="kirim" role="search"
        class="mt-7 flex h-14 w-full max-w-xl items-center rounded-full bg-white pl-5 pr-1.5 shadow-[0_16px_40px_-18px_rgb(0_0_0/0.6)] focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-white lg:mt-9">
        <x-ikon name="search" class="size-5 shrink-0 text-slate-500" />
        <label for="cari-berita" class="sr-only">Cari berita Kota Kendari</label>
        <input id="cari-berita" x-model="nilai" type="search" enterkeyhint="search" autocomplete="off"
          placeholder="Cari berita Kota Kendari"
          class="h-full min-w-0 flex-1 border-0 bg-transparent px-3 text-base text-tinta placeholder:text-slate-500 focus:outline-none focus:ring-0" />
        {{-- disabled sejak HTML awal: tanpa ini tombol sempat aktif sebelum Alpine siap, lalu mati lagi (berkedip saat muat ulang). --}}
        <button type="submit" disabled :disabled="!nilai.trim()"
          class="inline-flex h-11 shrink-0 items-center gap-1.5 rounded-full bg-main px-5 text-sm font-semibold text-white transition hover:bg-nthmain disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500">
          Cari
          <x-ikon name="external-link" class="size-3.5" />
        </button>
      </form>
      <p class="mt-2.5 text-xs font-medium text-white/90 [text-shadow:0_1px_2px_rgb(0_0_0/0.75),0_1px_10px_rgb(0_0_0/0.6)]">Hasil dibuka di tab baru, di portal berita berita.kendarikota.go.id</p>

      @if ($jumlahSlide > 1)
        <p class="mt-6 rounded-full bg-black/30 px-3 py-1 text-xs font-medium tabular-nums text-white/90 ring-1 ring-white/20 backdrop-blur lg:mt-8" aria-hidden="true">
          <span x-text="String(posisi).padStart(2, '0')">01</span> / {{ str_pad($jumlahSlide, 2, '0', STR_PAD_LEFT) }}
        </p>
      @endif
    </div>

    {{-- Kartu kaca "hari ini". Ponsel: geser menyamping. Desktop: tiga kartu di tepi bawah foto, dengan jarak kiri-kanan
         minimal 6rem supaya tidak tertutup tombol melayang (kiri bawah, components/public/alat-bantu).
         Alpine "cuacaKendari" (di <section>) mengisi cuaca BMKG di kartu tengah dan panel prakiraan di bawah hero.
         Ponsel: satu baris geser, ketiga kartu sama lebar dan sama tinggi (kartu cuaca diringkas supaya kartu samping
         tidak banyak ruang kosong). Desktop: grid dua baris [auto 1fr]; agenda & pengumuman di baris 1 (tingginya
         mengikuti isi, sama satu sama lain), kartu waktu & cuaca membentang dua baris sehingga kartu yang lebih tinggi
         itu tidak ikut meregangkan kartu samping. --}}
    <div class="relative z-[3] pb-6 pt-8 lg:pb-8 lg:pt-10">
      <ul aria-label="Hari ini di Kendari"
        class="grid snap-x snap-mandatory grid-cols-[repeat(3,85%)] grid-rows-1 gap-x-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:grid-cols-[repeat(3,60%)] lg:mx-auto lg:w-[min(64rem,calc(100%-12rem))] lg:grid-cols-[1fr_18rem_1fr] lg:grid-rows-[auto_1fr] lg:gap-x-4 lg:overflow-visible lg:px-0 [&::-webkit-scrollbar]:hidden">
        <li class="col-start-2 row-start-1 snap-center lg:col-start-1">
          <div class="{{ $kelasKaca }} flex h-full flex-col">
            <div class="flex items-center gap-3">
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-nthmain text-white">
                <x-ikon name="calendar-days" class="size-5" />
              </span>
              <h2 class="text-sm font-semibold">{{ $agendaLewat ? 'Agenda terakhir' : 'Agenda terdekat' }}</h2>
            </div>
            @if ($agendaPertama)
              <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <time datetime="{{ $tanggalAgenda->toDateString() }}" title="{{ \App\Support\Waktu::lengkap($tanggalAgenda) }}">{{ \App\Support\Waktu::relatif($tanggalAgenda) }}<span class="sr-only">, {{ \App\Support\Waktu::lengkap($tanggalAgenda) }}</span></time>
              </p>
              <p class="mt-0.5 line-clamp-2 font-medium leading-snug">{{ $agendaPertama->nama }}</p>
              @if ($agendaPertama->lokasi)
                <p class="mt-0.5 line-clamp-1 text-sm text-slate-600">{{ $agendaPertama->lokasi }}</p>
              @endif
            @else
              <p class="mt-3 text-sm leading-snug text-slate-600">Belum ada agenda yang tercatat.</p>
            @endif
            <a href="/event/agenda" wire:navigate class="mt-auto inline-flex min-h-10 items-center gap-1 pt-2 text-sm font-semibold text-nthmain hover:underline">
              Semua agenda <x-ikon name="arrow-right" class="size-4" />
            </a>
          </div>
        </li>

        {{-- Kartu waktu & cuaca. Ponsel: tampil pertama di baris geser, rata kiri dengan kepala ikon seperti kartu samping;
             jam di kiri dan cuaca di kanan supaya kartu pendek. Desktop: di tengah, semua terpusat bertumpuk.
             Tata letak lewat grid-template-areas; pembungkus kerangka dan isi cuaca memakai display:contents supaya
             anak-anaknya ikut menempati area grid kartu. --}}
        <li class="col-start-1 row-start-1 snap-center lg:col-start-2 lg:row-[1/3]">
          <div class="{{ $kelasKaca }} grid h-full grid-cols-[minmax(0,1fr)_auto] grid-rows-[auto_auto_auto_1fr] gap-x-3 [grid-template-areas:'kepala_kepala'_'jam_cuaca'_'detail_detail'_'aksi_aksi'] lg:grid-cols-1 lg:grid-rows-none lg:content-center lg:justify-items-center lg:text-center lg:[grid-template-areas:'kepala'_'jam'_'cuaca'_'detail'_'aksi']">
            <div class="flex items-center gap-3 [grid-area:kepala] lg:block">
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-main text-white lg:hidden">
                <x-ikon name="clock" class="size-5" />
              </span>
              <h2 class="text-sm font-semibold lg:text-[11px] lg:leading-normal lg:uppercase lg:tracking-[0.16em] lg:text-slate-500">Waktu &amp; cuaca<span class="hidden lg:inline"> Kendari</span></h2>
            </div>
            <div class="mt-3 min-w-0 [grid-area:jam] lg:mt-2">
              {{-- Jam hidup: titik dua berkedip tiap detik dan angka detik bergulir saat berganti (diam bila gerak dikurangi).
                   Pembaca layar hanya membaca jam:menit sekali (detik aria-hidden, tanpa aria-live). --}}
              <p x-data="jamWita()" translate="no" class="notranslate flex items-baseline gap-1.5 text-2xl font-light tabular-nums tracking-tight lg:justify-center lg:text-3xl">
                <span class="inline-flex items-baseline">
                  <span x-text="jam">{{ $hariIni->format('H') }}</span><span class="jam-titik" aria-hidden="true">:</span><span x-text="menit">{{ $hariIni->format('i') }}</span>
                  <span class="ml-1 inline-block overflow-hidden align-baseline text-base font-normal text-slate-500 lg:text-lg" aria-hidden="true"><span x-ref="detik" x-text="detik" class="inline-block">{{ $hariIni->format('s') }}</span></span>
                </span>
                <span class="text-sm font-medium text-slate-600 lg:text-base">WITA</span>
              </p>
              <p class="mt-0.5 text-xs text-slate-600 lg:mt-1 lg:text-sm">
                <time datetime="{{ $hariIni->toDateString() }}">{{ $hariIni->locale('id')->translatedFormat('l, j F Y') }}</time>
              </p>
            </div>

            {{-- Cuaca BMKG: kerangka saat memuat; bila gagal bagian ini tidak tampil (kartu tetap jam saja).
                 Kerangka meniru isi akhir (teks transparan yang sama, jadi tinggi dan lipatan barisnya identik di semua
                 lebar): bila tinggi hero berubah saat data tiba, foto latar (object-cover) ikut berskala dan tampak "zoom".
                 Kerangka disembunyikan lewat :class, bukan x-show: x-show menunda sembunyi ke frame berikut sehingga
                 kerangka dan isi sempat tampil bersamaan satu frame (hero melonjak lalu kembali). --}}
            <div class="contents select-none text-transparent" :class="memuat ? '' : '!hidden'" aria-hidden="true">
              <div class="mt-3 [grid-area:cuaca] motion-safe:animate-pulse lg:w-full lg:border-t lg:border-black/5 lg:pt-3">
                <p class="flex items-center justify-end gap-1.5 lg:justify-center lg:gap-2">
                  <span class="size-7 shrink-0 rounded-full bg-black/5 lg:size-8"></span>
                  <span class="rounded-full bg-black/5 text-2xl font-light tabular-nums">00°C</span>
                  <span class="hidden rounded-full bg-black/5 text-sm font-medium leading-4 lg:inline">Cerah Berawan</span>
                </p>
                <p class="mt-0.5 text-right text-xs font-medium leading-4 lg:hidden"><span class="rounded-full bg-black/5">Cerah Berawan</span></p>
              </div>
              <p class="mt-2 text-xs [grid-area:detail] motion-safe:animate-pulse lg:mt-1"><span class="rounded-full bg-black/5">Lembap 00% · Angin 0 km/j</span></p>
              <div class="mt-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 self-end [grid-area:aksi] motion-safe:animate-pulse lg:mt-2.5 lg:justify-center lg:self-auto">
                <span class="inline-flex min-h-9 items-center gap-1 rounded-full bg-black/5 px-3 text-xs font-semibold">Prakiraan per jam <span class="size-3.5"></span></span>
                <span class="rounded-full bg-black/5 text-[11px]">Sumber: BMKG</span>
              </div>
            </div>
            <template x-if="sekarang">
              <div class="contents">
                <div class="mt-3 [grid-area:cuaca] lg:w-full lg:border-t lg:border-black/5 lg:pt-3">
                  <p class="flex items-center justify-end gap-1.5 lg:justify-center lg:gap-2">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-7 shrink-0 text-nthmain lg:size-8" x-html="sekarang.svg"></svg>
                    <span translate="no" class="notranslate text-2xl font-light tabular-nums" x-text="sekarang.suhu + '°C'"></span>
                    {{-- leading-4: bila terlipat dua baris tetap 2rem (= tinggi ikon), jadi tinggi kartu sama dengan kerangka. --}}
                    <span class="hidden text-left text-sm font-medium leading-4 lg:inline" x-text="sekarang.kondisi"></span>
                  </p>
                  <p class="mt-0.5 max-w-[8rem] text-right text-xs font-medium leading-4 lg:hidden" x-text="sekarang.kondisi"></p>
                </div>
                <p class="mt-2 text-xs text-slate-600 [grid-area:detail] lg:mt-1">
                  <template x-if="sekarang.kelembapan !== null"><span>Lembap <span translate="no" class="notranslate" x-text="sekarang.kelembapan + '%'"></span></span></template>
                  <template x-if="sekarang.kelembapan !== null && sekarang.angin !== null"><span aria-hidden="true"> · </span></template>
                  <template x-if="sekarang.angin !== null"><span>Angin <span translate="no" class="notranslate" x-text="sekarang.angin + ' km/j'"></span></span></template>
                </p>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 self-end [grid-area:aksi] lg:mt-2.5 lg:justify-center lg:self-auto">
                  <button type="button" x-on:click="buka = !buka" :aria-expanded="buka" aria-controls="prakiraan-cuaca"
                    class="inline-flex min-h-9 items-center gap-1 rounded-full bg-main/[0.07] px-3 text-xs font-semibold text-nthmain transition hover:bg-main/[0.12]">
                    Prakiraan per jam
                    <x-ikon name="chevron-down" ::class="buka && 'rotate-180'" class="size-3.5 transition-transform" />
                  </button>
                  <a href="https://www.bmkg.go.id" target="_blank" rel="noopener" class="text-[11px] text-slate-500 hover:underline">
                    Sumber: BMKG<span class="sr-only"> (tab baru)</span>
                  </a>
                </div>
              </div>
            </template>
          </div>
        </li>

        <li class="col-start-3 row-start-1 snap-center">
          <div class="{{ $kelasKaca }} flex h-full flex-col">
            <div class="flex items-center gap-3">
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-darurat text-white">
                <x-ikon name="megaphone" class="size-5" />
              </span>
              <h2 class="text-sm font-semibold">Pengumuman terbaru</h2>
            </div>
            @if ($pengumumanPertama)
              <a href="{{ $pengumumanPertama->tautanDokumen() ?? $pengumumanPertama->link }}" target="_blank" rel="noopener" class="group mt-3 block">
                <span class="line-clamp-2 font-medium leading-snug group-hover:underline">{{ $pengumumanPertama->judul }}</span>
                <span class="sr-only">(tab baru)</span>
              </a>
              <p class="mt-0.5 text-sm text-slate-600">
                <time datetime="{{ $tanggalPengumuman->toDateString() }}" title="{{ \App\Support\Waktu::lengkap($tanggalPengumuman, false) }}">{{ \App\Support\Waktu::relatif($tanggalPengumuman) }}<span class="sr-only">, {{ \App\Support\Waktu::lengkap($tanggalPengumuman, false) }}</span></time>
                @if ($pengumumanPertama->sumber) · {{ $pengumumanPertama->sumber }} @endif
              </p>
            @else
              <p class="mt-3 text-sm leading-snug text-slate-600">Belum ada pengumuman yang tercatat.</p>
            @endif
            <a href="/event/pengumuman" wire:navigate class="mt-auto inline-flex min-h-10 items-center gap-1 pt-2 text-sm font-semibold text-nthmain hover:underline">
              Semua pengumuman <x-ikon name="arrow-right" class="size-4" />
            </a>
          </div>
        </li>
      </ul>
    </div>
  </div>

  {{-- Panel prakiraan per jam (disclosure, bukan modal): 8 periode BMKG per 3 jam, ±24 jam ke depan.
       Melayang (absolute) tepat di bawah baris kartu dan menutupi awal seksi berikutnya, seperti menu tarik-turun:
       tinggi hero tidak berubah, jadi foto latar tidak berskala ulang (dulu tampak berubah/zoom dan patah-patah di
       ponsel) dan tidak muncul pita gelap di bawah foto. Animasinya hanya opacity + geser (murah, tanpa hitung ulang
       tata letak). Tutup lewat tombol, Escape, atau klik di luar panel (kecuali tombol pembukanya). --}}
  <div id="prakiraan-cuaca" x-show="buka && data" x-cloak role="region" aria-label="Prakiraan cuaca per jam"
    x-on:keydown.escape.window="buka = false"
    x-on:click.outside="if (! $event.target.closest('[aria-controls=prakiraan-cuaca]')) buka = false"
    x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none"
    x-transition:enter-start="-translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none"
    x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-2 opacity-0"
    class="absolute inset-x-0 top-full z-[4] -mt-3 lg:-mt-5">
    <div class="px-4 lg:mx-auto lg:w-[min(64rem,calc(100%-12rem))] lg:px-0">
      <div class="rounded-3xl bg-white p-5 text-tinta shadow-[0_28px_60px_-20px_rgb(0_0_0/0.5)] ring-1 ring-black/5">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <h2 class="text-sm font-semibold">Prakiraan 24 jam ke depan</h2>
            <p class="mt-0.5 text-xs text-slate-600">
              <span x-text="data?.lokasi"></span><template x-if="data?.diperbarui"><span> · analisis BMKG <span x-text="data.diperbarui"></span></span></template>
            </p>
          </div>
          <button type="button" x-on:click="buka = false" class="inline-flex min-h-9 shrink-0 items-center gap-1 rounded-full px-3 text-xs font-semibold text-slate-600 transition hover:bg-black/5">
            Tutup <x-ikon name="x" class="size-3.5" />
          </button>
        </div>
        <ul class="mt-3 flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-8 lg:overflow-visible lg:pb-0">
          <template x-for="p in (data?.prakiraan ?? [])" :key="(p.hari ?? '') + p.jam">
            <li class="w-[5.5rem] shrink-0 rounded-2xl bg-white/70 px-2 py-2.5 text-center ring-1 ring-black/5 lg:w-auto">
              <p class="text-xs font-semibold text-slate-600" translate="no"><span x-text="p.hari ? p.hari + ' ' : ''"></span><span x-text="p.jam"></span></p>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mx-auto mt-1.5 size-7 text-nthmain" x-html="p.svg"></svg>
              <p translate="no" class="notranslate mt-1 text-lg font-light tabular-nums" x-text="p.suhu + '°'"></p>
              <p class="mt-0.5 line-clamp-2 text-[11px] leading-tight text-slate-600" x-text="p.kondisi"></p>
            </li>
          </template>
        </ul>
      </div>
    </div>
  </div>
</section>
