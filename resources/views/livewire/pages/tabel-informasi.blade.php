@use('App\Livewire\Pages\TabelInformasi')

@php
  $perda = $jenis === 'peraturan-daerah';
  $label = config('menu.tunggal.' . $jenis . '.label');
  $saring = $kata !== '' || $sumberAktif;
  $kelasChip = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $chipAktif = 'bg-nthmain/10 text-main ring-1 ring-inset ring-nthmain/50';
  $chipPasif = 'text-slate-700 ring-1 ring-inset ring-black/10 hover:bg-white';
  $kelasTombol = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $ppid = route('menuPPIDFormPermohonan');
  $judulBaris = $jenis === 'statistik' ? 'h3' : 'h4';
@endphp

{{-- Arsip, Peraturan Daerah, Statistik dalam dunia beranda (kerangka ringkas, pil halaman dokumen). Daftar ala Pengumuman:
     ubin, judul (seluruh baris satu tautan), sumber/tanggal/tujuan tautan. Perda: kartu JDIH Kota Kendari di layar
     pertama; perda tanpa naskah menaut ke JDIH. Dokumen tanpa berkas: tawaran permohonan lewat PPID. --}}
<div>
  <x-kendari-kita.kerangka :judul="$konfig['judul']" :aksen="$konfig['aksen']" :keterangan="$deskripsi" :href="$konfig['href']" :menu="$menu"
    :remah="[[$label, null]]" label-nav="Halaman dokumen" :tetangga="false" ringkas>

    @if ($perda)
      {{-- Jalan utama untuk naskah: JDIH Kota Kendari (dan database peraturan BPK). --}}
      <section aria-labelledby="judul-jdih" class="relative mb-8 overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:mb-10 lg:p-8">
        <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full bg-white/[0.06]"></span>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
          <div class="flex gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white/10"><x-ikon name="landmark" class="size-6" /></span>
            <div class="min-w-0">
              <h2 id="judul-jdih" class="text-balance text-xl font-semibold leading-snug lg:text-2xl">Naskah lengkap ada di <span class="font-aksen font-normal italic">JDIH Kota Kendari</span></h2>
              <p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/80 lg:text-base">
                Daftar di halaman ini baru memuat sebagian perda{{ $tanpaNaskah > 0 && $tanpaNaskah >= $hasil->total() ? ' dan belum menyertakan naskahnya' : '' }}.
                Naskah resmi peraturan daerah dan produk hukum Kota Kendari lainnya tersedia di Jaringan Dokumentasi dan Informasi Hukum (JDIH) Kota Kendari.
              </p>
            </div>
          </div>
          <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center lg:flex-col lg:items-stretch">
            <a href="{{ TabelInformasi::JDIH }}" target="_blank" rel="noopener"
              class="{{ $kelasTombol }} justify-center bg-white text-main hover:bg-krem focus-visible:outline-white">
              Buka JDIH Kota Kendari <x-ikon name="arrow-up-right" class="size-4" /><span class="sr-only"> (jdih.kendarikota.go.id, tab baru)</span>
            </a>
            <a href="{{ TabelInformasi::BPK_PERDA }}" target="_blank" rel="noopener"
              class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-5 text-sm font-semibold text-white/90 ring-1 ring-white/25 transition hover:bg-white/10">
              Database Peraturan BPK <x-ikon name="arrow-up-right" class="size-4" /><span class="sr-only"> (peraturan.bpk.go.id, tab baru)</span>
            </a>
          </div>
        </div>
      </section>
    @endif

    <div @class(['flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between lg:gap-6', 'mb-4' => $daftarSumber->count() > 1, 'mb-8 lg:mb-10' => $daftarSumber->count() <= 1])>
      <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
        <label for="cari-dokumen" class="sr-only">{{ $konfig['placeholder'] }}</label>
        <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
        <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
        <input id="cari-dokumen" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
          placeholder="{{ $konfig['placeholder'] }}"
          class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
      </form>
      <p aria-live="polite" class="shrink-0 text-sm text-slate-600">
        @if ($hasil->total())
          <span class="font-semibold tabular-nums text-tinta">{{ number_format($hasil->total(), 0, ',', '.') }}</span> {{ $konfig['satuan'] }}{{ $sumberAktif ? ' dari ' . $sumberAktif : '' }}{{ $kata !== '' ? ' cocok dengan “' . $kata . '”' : '' }}
        @else
          Tidak ada {{ $konfig['satuan'] }}{{ $kata !== '' ? ' yang cocok dengan “' . $kata . '”' : '' }}
        @endif
      </p>
    </div>

    @if ($daftarSumber->count() > 1)
      <div x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
        role="group" aria-label="Sumber dokumen" class="relative mb-8 flex gap-2 overflow-x-auto [scrollbar-width:none] lg:mb-10 [&::-webkit-scrollbar]:hidden">
        <button type="button" wire:click="$set('sumber', '')" aria-pressed="{{ $sumberAktif ? 'false' : 'true' }}"
          @class([$kelasChip, $chipAktif => ! $sumberAktif, $chipPasif => $sumberAktif])>
          @if (! $sumberAktif) <x-ikon name="check" class="size-4" /> @endif
          Semua sumber <span class="text-xs tabular-nums text-slate-600">{{ $daftarSumber->sum() }}<span class="sr-only"> {{ $konfig['satuan'] }}</span></span>
        </button>
        @foreach ($daftarSumber as $nama => $n)
          <button type="button" wire:key="sumber-{{ md5($nama) }}" wire:click="$set('sumber', @js($nama))" aria-pressed="{{ $sumberAktif === $nama ? 'true' : 'false' }}"
            @class([$kelasChip, $chipAktif => $sumberAktif === $nama, $chipPasif => $sumberAktif !== $nama])>
            @if ($sumberAktif === $nama) <x-ikon name="check" class="size-4" /> @endif
            {{ $nama }} <span class="text-xs tabular-nums text-slate-600">{{ $n }}<span class="sr-only"> {{ $konfig['satuan'] }}</span></span>
          </button>
        @endforeach
      </div>
    @endif

    <section aria-labelledby="judul-daftar-dokumen">
      <h2 id="judul-daftar-dokumen" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar {{ mb_strtolower($label) }}</h2>

      <div wire:loading.class="opacity-60" wire:target="cari, sumber, hapusSaringan, gotoPage, nextPage, previousPage" class="transition-opacity">
        @forelse ($grup as $nama => $baris)
          <div wire:key="grup-{{ $jenis }}-{{ $nama }}" @class(['mt-8 lg:mt-10' => ! $loop->first])>
            @if ($nama !== '')
              <h3 class="mb-3 flex items-center gap-3 text-base font-semibold tabular-nums text-tinta lg:text-lg">
                <span class="shrink-0">{{ $nama }}</span>
                <span aria-hidden="true" class="h-px flex-1 bg-black/10"></span>
              </h3>
            @endif
            <ol class="divide-y divide-black/[0.06] overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5">
              @foreach ($baris as $b)
                @php
                  // Tujuan baris: berkas dokumen; perda tanpa naskah menaut ke JDIH.
                  $keJdih = $perda && ! $b['tautan'];
                  $tujuan = $b['tautan'] ?? ($keJdih ? TabelInformasi::JDIH : null);
                @endphp
                <li wire:key="dokumen-{{ $b['kode'] }}" @class(['group relative flex items-start gap-4 p-4 transition-colors sm:items-center sm:gap-5 sm:px-6 sm:py-5', 'hover:bg-krem/60' => $tujuan])>
                  <x-dokumen.ubin :ubin="$b['ubin']" />
                  <div class="min-w-0 flex-1">
                    <{{ $judulBaris }} class="text-balance font-semibold leading-snug text-tinta lg:text-lg">
                      @if ($tujuan)
                        {{-- Tautan membentang ke seluruh baris (after:inset-0); tautan PPID di baris berada di atasnya. --}}
                        <a href="{{ $tujuan }}" target="_blank" rel="noopener" @if (! empty($konfig['hitung']) && $b['tautan']) wire:click="hitungUnduhan('{{ $b['kode'] }}')" @endif
                          class="underline-offset-4 after:absolute after:inset-0 group-hover:underline focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-nthmain">{{ $b['judul'] }}<span class="sr-only"> ({{ $keJdih ? 'cari naskahnya di JDIH Kota Kendari' : $b['jenis'] }}, tab baru)</span></a>
                      @else
                        {{ $b['judul'] }}
                      @endif
                    </{{ $judulBaris }}>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                      @foreach ($b['meta'] as [$ikon, $teks])
                        <span class="inline-flex min-w-0 items-center gap-1.5"><x-ikon :name="$ikon" class="size-3.5 shrink-0 text-slate-500" />{{ $teks }}</span>
                      @endforeach
                      @if ($keJdih)
                        <span class="inline-flex items-center gap-1.5 font-medium text-nthmain"><x-ikon name="landmark" class="size-3.5 shrink-0" />Naskah di JDIH Kota Kendari</span>
                      @elseif ($b['tautan'])
                        <span class="inline-flex items-center gap-1.5"><x-ikon name="file-text" class="size-3.5 shrink-0 text-slate-500" />{{ $b['jenis'] }}</span>
                      @else
                        <span class="inline-flex items-center gap-1.5 text-slate-600"><x-ikon name="file-question" class="size-3.5 shrink-0 text-slate-500" />Dokumen belum tersedia</span>
                        <a href="{{ $ppid }}" wire:navigate class="relative z-10 inline-flex min-h-8 items-center font-semibold text-nthmain underline-offset-4 hover:underline">Minta lewat PPID<span class="sr-only">: {{ $b['judul'] }}</span></a>
                      @endif
                    </div>
                  </div>
                  @if ($tujuan)
                    <span aria-hidden="true" class="hidden size-10 shrink-0 items-center justify-center rounded-full text-nthmain ring-1 ring-black/10 transition group-hover:bg-main group-hover:text-white sm:inline-flex">
                      <x-ikon name="arrow-up-right" class="size-4" />
                    </span>
                  @endif
                </li>
              @endforeach
            </ol>
          </div>
        @empty
          <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain">
              <x-ikon :name="$saring ? 'search' : 'inbox'" class="size-6" />
            </span>
            @if ($saring)
              <p class="mt-4 text-balance text-lg font-semibold">Tidak ada {{ $konfig['satuan'] }}{{ $kata !== '' ? ' yang cocok dengan “' . $kata . '”' : '' }}</p>
              <p class="mx-auto mt-1 max-w-md text-slate-600">
                {{ $perda ? 'Perda yang Anda cari mungkin belum tercatat di portal. Naskah lengkapnya bisa dicari di JDIH Kota Kendari.' : 'Coba kata lain atau sebagian judul. Dokumen yang Anda perlukan belum ada? Ajukan permohonan informasi lewat PPID.' }}
              </p>
              <div class="mt-5 flex flex-wrap justify-center gap-2">
                <button type="button" wire:click="hapusSaringan" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Hapus pencarian</button>
                @if ($perda)
                  <a href="{{ TabelInformasi::JDIH }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem">Cari di JDIH <x-ikon name="arrow-up-right" class="size-4" /><span class="sr-only"> (tab baru)</span></a>
                @else
                  <a href="{{ $ppid }}" wire:navigate class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem">Minta lewat PPID</a>
                @endif
              </div>
            @else
              <p class="mt-4 text-lg font-semibold">Belum ada {{ $konfig['satuan'] }}</p>
              <p class="mt-1 text-slate-600">Dokumen yang diterbitkan perangkat daerah akan tampil di halaman ini.</p>
            @endif
          </div>
        @endforelse
      </div>

      <div class="mt-10 lg:mt-12">{{ $hasil->links('pagination.pil', ['satuan' => 'dokumen']) }}</div>
    </section>

    @if ($perda)
      {{-- Perda APBD dan lampirannya diunggah BKAD sebagai dokumen anggaran di Arsip. --}}
      <a href="/arsip?cari=perda" wire:navigate
        class="group mt-8 flex items-center gap-4 rounded-3xl bg-white p-4 ring-1 ring-black/5 transition hover:ring-nthmain/30 sm:p-5 lg:mt-10">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="archive" class="size-5" /></span>
        <span class="min-w-0 flex-1">
          <span class="block font-semibold text-tinta">Perda tentang APBD ada di Arsip</span>
          <span class="block text-sm text-slate-600">Perda APBD, penjabaran, dan lampirannya diunggah bersama dokumen anggaran.</span>
        </span>
        <x-ikon name="arrow-right" class="size-4 shrink-0 text-nthmain transition group-hover:translate-x-0.5" />
      </a>
    @endif
  </x-kendari-kita.kerangka>
</div>
