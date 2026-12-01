@use('App\Support\Gambar')
@use('App\Support\Teks')

@php
  $saring = $kata !== '' || $sumberAktif;
  $kelasChip = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $chipAktif = 'bg-nthmain/10 text-main ring-1 ring-inset ring-nthmain/50';
  $chipPasif = 'text-slate-700 ring-1 ring-inset ring-black/10 hover:bg-white';
  $kelasTombol = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  // Bagikan mengirim tautan halaman ini (portal resmi go.id) yang langsung menyaring ke pengumuman itu.
  $dataBagikan = fn ($item) => [
    'title' => Teks::judul($item->judul),
    'text'  => Teks::judul($item->judul) . (Teks::judul($item->sumber) !== '' ? ' (' . Teks::judul($item->sumber) . ')' : ''),
    'url'   => url('/event/pengumuman') . '?cari=' . rawurlencode(Teks::judul($item->judul)),
  ];
  $keteranganTautan = fn ($item) => \App\Support\Tautan::keterangan($item->tautanDokumen());
@endphp

{{-- Pengumuman resmi dalam dunia beranda (hero ringkas): pencarian, saringan sumber (perangkat daerah penerbit) satu
     baris geser, pengumuman terbaru disorot, lalu daftar bertanggal. Tanpa gambar unggahan dipakai gambar default
     pengumuman. Tiap baris satu tautan ke dokumen (seluruh baris bisa diklik); kutipan deskripsi dan tombol
     "Selengkapnya" membuka modal detail (<x-pengumuman.detail>); gambar (asli maupun default) bisa diperbesar; bisa
     dibagikan. --}}
<div>
  <x-kendari-kita.kerangka judul="Pengumuman" aksen="Resmi" :keterangan="$deskripsi" href="/event/pengumuman" :menu="config('menu.event.menu')"
    :remah="[['Event', null], ['Pengumuman', null]]" label-nav="Halaman event" :tetangga="false" ringkas>
    <div x-data="galeri({ Hash: false })">
      <div @class(['flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between lg:gap-6', 'mb-4' => $daftarSumber->count() > 1, 'mb-8 lg:mb-10' => $daftarSumber->count() <= 1])>
        <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
          <label for="cari-pengumuman" class="sr-only">Cari pengumuman</label>
          <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
          <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
          <input id="cari-pengumuman" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
            placeholder="Cari judul atau perangkat daerah"
            class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
        </form>
        {{-- Ringkasan hasil tampil saat menyaring; jumlah keseluruhan ada di chip "Semua sumber". --}}
        <p aria-live="polite" @class(['shrink-0 text-sm text-slate-600', 'sr-only' => ! $saring || ! $pengumuman->total()])>
          @if ($pengumuman->total())
            <span class="tabular-nums">{{ $pengumuman->total() }}</span> pengumuman{{ $sumberAktif ? ' dari ' . $sumberAktif : '' }}{{ $kata !== '' ? ' cocok dengan “' . $kata . '”' : '' }}.
          @else
            Tidak ada pengumuman{{ $kata !== '' ? ' yang cocok dengan “' . $kata . '”' : '' }}.
          @endif
        </p>
      </div>

      @if ($daftarSumber->count() > 1)
        <div x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
          role="group" aria-label="Sumber pengumuman" class="relative mb-8 flex gap-2 overflow-x-auto [scrollbar-width:none] lg:mb-10 [&::-webkit-scrollbar]:hidden">
          <button type="button" wire:click="$set('sumber', '')" aria-pressed="{{ $sumberAktif ? 'false' : 'true' }}"
            @class([$kelasChip, $chipAktif => ! $sumberAktif, $chipPasif => $sumberAktif])>
            @if (! $sumberAktif) <x-ikon name="check" class="size-4" /> @endif
            Semua sumber <span class="text-xs tabular-nums text-slate-600">{{ $daftarSumber->sum() }}<span class="sr-only"> pengumuman</span></span>
          </button>
          @foreach ($daftarSumber as $nama => $n)
            <button type="button" wire:key="sumber-{{ md5($nama) }}" wire:click="$set('sumber', @js($nama))" aria-pressed="{{ $sumberAktif === $nama ? 'true' : 'false' }}"
              @class([$kelasChip, $chipAktif => $sumberAktif === $nama, $chipPasif => $sumberAktif !== $nama])>
              @if ($sumberAktif === $nama) <x-ikon name="check" class="size-4" /> @endif
              {{ $nama }} <span class="text-xs tabular-nums text-slate-600">{{ $n }}<span class="sr-only"> pengumuman</span></span>
            </button>
          @endforeach
        </div>
      @endif

      @if ($sorotan)
        @php
          $judulSorotan = Teks::judul($sorotan->judul);
          $sumberSorotan = Teks::judul($sorotan->sumber);
          $tautanSorotan = $sorotan->tautanDokumen();
          $fotoSorotan = Gambar::ada($sorotan->gambar);
          $ringkasSorotan = Teks::kalimat($sorotan->deskripsiTeks());
        @endphp
        <section aria-labelledby="judul-pengumuman-terbaru" class="mb-12 lg:mb-16">
          <h2 id="judul-pengumuman-terbaru" class="mb-5 text-2xl font-light tracking-tight lg:text-[2rem]">Pengumuman <span class="font-aksen italic text-slate-600">terbaru</span></h2>
          <article x-data="{ detail: false }" class="grid overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5 lg:grid-cols-12">
            @if ($fotoSorotan)
              {{-- Poster pengumuman sering memuat teks di bagian atas: dipotong dari atas, versi utuh lewat perbesar. --}}
              <a href="{{ asset('storage/' . $sorotan->gambar) }}" data-fancybox="pengumuman" data-caption="{{ $judulSorotan }}" aria-label="Perbesar gambar {{ $judulSorotan }}"
                class="group block cursor-zoom-in overflow-hidden bg-krem-tua lg:col-span-5">
                <img src="{{ Gambar::kecil($sorotan->gambar, 960) }}" srcset="{{ Gambar::kecil($sorotan->gambar, 480) }} 480w, {{ Gambar::kecil($sorotan->gambar, 960) }} 960w"
                  sizes="(min-width: 1024px) 40vw, 100vw" alt="" width="960" height="600" decoding="async"
                  class="aspect-[16/10] size-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.03] lg:aspect-auto lg:min-h-[20rem]" />
              </a>
            @else
              <a href="{{ Gambar::bawaan('pengumuman') }}" data-fancybox="pengumuman" data-type="image" data-caption="{{ $judulSorotan }}" aria-label="Perbesar gambar {{ $judulSorotan }}"
                class="group block cursor-zoom-in overflow-hidden bg-krem-tua lg:col-span-5">
                <img src="{{ Gambar::bawaan('pengumuman') }}" alt="" width="1600" height="1000" decoding="async"
                  class="aspect-[16/10] size-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03] lg:aspect-auto lg:min-h-[20rem]" />
              </a>
            @endif
            <div class="flex p-6 lg:col-span-7 lg:p-10">
              <div class="flex min-w-0 flex-1 flex-col">
                <h3 class="text-balance text-2xl font-semibold leading-tight text-tinta lg:text-[2rem]">{{ $judulSorotan }}</h3>
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600 lg:text-base">
                  <span class="inline-flex items-center gap-1.5">
                    <x-ikon name="calendar-days" class="size-4 shrink-0 text-nthmain" />
                    <time datetime="{{ $sorotan->tanggal->toDateString() }}">{{ $sorotan->tanggal->copy()->locale('id')->translatedFormat('j F Y') }}</time>
                  </span>
                  @if ($sumberSorotan !== '')
                    <span class="inline-flex items-center gap-1.5"><x-ikon name="building-2" class="size-4 shrink-0 text-nthmain" />{{ $sumberSorotan }}</span>
                  @endif
                  @if ($sorotan->tanggal->gte($batasBaru))
                    <span class="rounded-full bg-main px-2.5 py-0.5 text-xs font-semibold text-white">Baru</span>
                  @endif
                </div>
                @if ($ringkasSorotan !== '')
                  <p class="mt-4 line-clamp-4 max-w-prose leading-relaxed text-slate-600">{{ $ringkasSorotan }}</p>
                @endif
                <div class="mt-auto flex flex-wrap items-center gap-2 pt-8">
                  @if ($tautanSorotan)
                    <a href="{{ $tautanSorotan }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                      <x-ikon name="file-text" class="size-4" /> Buka dokumen<span class="sr-only"> ({{ $sorotan->jenisDokumen() }}, tab baru)</span>
                    </a>
                  @endif
                  <button type="button" x-on:click="detail = true" aria-haspopup="dialog" class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem hover:ring-nthmain/30">
                    <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $judulSorotan }}</span>
                  </button>
                  <button type="button" x-data="bagikan(@js($dataBagikan($sorotan)))" x-on:click="bagikan()"
                    class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem hover:ring-nthmain/30">
                    <x-ikon name="share-2" class="size-4" x-show="!tersalin" />
                    <x-ikon name="check" class="size-4 text-emerald-700" x-show="tersalin" x-cloak />
                    <span aria-live="polite" x-text="tersalin ? 'Tautan disalin' : 'Bagikan'">Bagikan</span>
                  </button>
                  <span class="w-full text-xs text-slate-600 sm:ml-1 sm:w-auto">{{ $tautanSorotan ? $keteranganTautan($sorotan) : 'Dokumen belum tersedia' }}</span>
                </div>
              </div>
            </div>
            {{-- Sorotan berganti mengikuti filter (morph Livewire pada elemen yang sama): isi modal tidak dibuat malas. --}}
            <x-pengumuman.detail :item="$sorotan" :malas="false" />
          </article>
        </section>
      @endif

      <section aria-labelledby="judul-daftar-pengumuman">
        <h2 id="judul-daftar-pengumuman" tabindex="-1" data-fokus-paginasi
          @class(['mb-5 text-2xl font-light tracking-tight focus:outline-none lg:text-[2rem]' => $sorotan && $daftar->isNotEmpty(), 'sr-only' => ! ($sorotan && $daftar->isNotEmpty())])>
          @if ($sorotan)
            Pengumuman <span class="font-aksen italic text-slate-600">sebelumnya</span>
          @else
            Daftar pengumuman
          @endif
        </h2>

        <div wire:loading.class="opacity-60" wire:target="cari, sumber, gotoPage, nextPage, previousPage" class="transition-opacity">
          @if ($daftar->isNotEmpty())
            <ol class="divide-y divide-black/[0.06] overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5">
              @foreach ($daftar as $item)
                @php
                  $judul = Teks::judul($item->judul);
                  $tautan = $item->tautanDokumen();
                  $ringkas = Teks::kalimat($item->deskripsiTeks());
                @endphp
                <li wire:key="pengumuman-{{ $item->id }}" x-data="{ detail: false }" class="group relative flex items-start gap-4 p-4 transition-colors hover:bg-krem/60 sm:items-center sm:gap-5 sm:px-6 sm:py-5">
                  <x-event.ubin-tanggal :tanggal="$item->tanggal" />
                  {{-- Ponsel: gambar di bawah keterangan supaya kolom judul tetap lebar; mulai sm di kanan. Tanpa gambar
                       unggahan: gambar default pengumuman. Keduanya bisa diperbesar. --}}
                  <div class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-5">
                    <div class="min-w-0 flex-1">
                      <h3 class="text-balance font-semibold leading-snug text-tinta lg:text-lg">
                        @if ($tautan)
                          {{-- Tautan membentang ke seluruh baris (after:inset-0); gambar dan tombol bagikan berada di atasnya. --}}
                          <a href="{{ $tautan }}" target="_blank" rel="noopener"
                            class="underline-offset-4 after:absolute after:inset-0 group-hover:underline focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-nthmain">{{ $judul }}<span class="sr-only"> ({{ $item->jenisDokumen() }}, tab baru)</span></a>
                        @else
                          {{ $judul }}
                        @endif
                      </h3>
                      <p class="sr-only"><time datetime="{{ $item->tanggal->toDateString() }}">{{ $item->tanggal->copy()->locale('id')->translatedFormat('j F Y') }}</time></p>
                      <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                        <span class="inline-flex min-w-0 items-center gap-1.5"><x-ikon name="building-2" class="size-3.5 shrink-0 text-slate-500" />{{ Teks::judul($item->sumber) ?: 'Pemerintah Kota Kendari' }}</span>
                        <span class="inline-flex items-center gap-1.5"><x-ikon name="file-text" class="size-3.5 shrink-0 text-slate-500" />{{ $tautan ? $item->jenisDokumen() : 'Dokumen belum tersedia' }}</span>
                        @if ($item->tanggal->gte($batasBaru))
                          <span class="rounded-full bg-main px-2 py-0.5 text-xs font-semibold text-white">Baru</span>
                        @endif
                      </div>
                      @if ($ringkas !== '')
                        <p class="mt-2 line-clamp-2 max-w-prose text-sm leading-relaxed text-slate-600">{{ $ringkas }}</p>
                      @endif
                      {{-- Di atas tautan baris (z-10): membuka modal detail, bukan dokumen. --}}
                      <button type="button" x-on:click="detail = true" aria-haspopup="dialog"
                        class="relative z-10 mt-3 inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold text-nthmain ring-1 ring-black/10 transition hover:bg-krem hover:ring-nthmain/30">
                        <x-ikon name="book-open" class="size-4" /> Selengkapnya<span class="sr-only"> {{ $judul }}</span>
                      </button>
                    </div>
                    @if (Gambar::ada($item->gambar))
                      <a href="{{ asset('storage/' . $item->gambar) }}" data-fancybox="pengumuman" data-caption="{{ $judul }}" aria-label="Perbesar gambar {{ $judul }}"
                        class="relative z-10 mt-3 block h-20 w-28 shrink-0 cursor-zoom-in overflow-hidden rounded-2xl bg-krem-tua ring-1 ring-black/5 sm:mt-0 sm:size-20">
                        <img src="{{ Gambar::kecil($item->gambar, 240) }}" alt="" width="240" height="240" loading="lazy" decoding="async" class="size-full object-cover object-top" />
                      </a>
                    @else
                      <a href="{{ Gambar::bawaan('pengumuman') }}" data-fancybox="pengumuman" data-type="image" data-caption="{{ $judul }}" aria-label="Perbesar gambar {{ $judul }}"
                        class="relative z-10 mt-3 block h-20 w-28 shrink-0 cursor-zoom-in overflow-hidden rounded-2xl bg-krem-tua ring-1 ring-black/5 sm:mt-0 sm:size-20">
                        <img src="{{ Gambar::bawaan('pengumuman') }}" alt="" width="240" height="240" loading="lazy" decoding="async" class="size-full object-cover" />
                      </a>
                    @endif
                  </div>
                  <button type="button" x-data="bagikan(@js($dataBagikan($item)))" x-on:click="bagikan()"
                    :aria-label="tersalin ? 'Tautan disalin' : @js('Bagikan ' . $judul)" aria-label="Bagikan {{ $judul }}"
                    class="relative z-10 inline-flex size-10 shrink-0 items-center justify-center rounded-full text-nthmain ring-1 ring-black/10 transition hover:bg-white hover:ring-nthmain/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                    <x-ikon name="share-2" class="size-4" x-show="!tersalin" />
                    <x-ikon name="check" class="size-4 text-emerald-700" x-show="tersalin" x-cloak />
                  </button>
                  <x-pengumuman.detail :item="$item" />
                </li>
              @endforeach
            </ol>
          @elseif (! $sorotan)
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
              <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain">
                <x-ikon :name="$saring ? 'search' : 'megaphone'" class="size-6" />
              </span>
              @if ($saring)
                <p class="mt-4 text-balance text-lg font-semibold">Tidak ada pengumuman{{ $kata !== '' ? ' yang cocok dengan “' . $kata . '”' : '' }}</p>
                <p class="mt-1 text-slate-600">Coba kata lain, misalnya nama dokumen atau perangkat daerah.</p>
                <button type="button" wire:click="tampilkanSemua" class="mt-5 {{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Tampilkan semua</button>
              @else
                <p class="mt-4 text-lg font-semibold">Belum ada pengumuman</p>
                <p class="mt-1 text-slate-600">Pengumuman resmi perangkat daerah akan tampil di halaman ini.</p>
              @endif
            </div>
          @endif
        </div>

        <div class="mt-10 lg:mt-12">{{ $pengumuman->links('pagination.pil', ['satuan' => 'pengumuman']) }}</div>
      </section>
    </div>
  </x-kendari-kita.kerangka>
</div>
