@inject('portal', 'App\Support\PortalData')

@php
  // Pil Direktori: Aplikasi Layanan, lalu kategori dengan jumlah lokasi; kategori kosong diredupkan di akhir (PortalData::menuDirektori).
  $menu = $portal->menuDirektori();
  $href = '/direktori/' . $kategori->slug;
  $kelasTombol = 'inline-flex min-h-10 items-center gap-1.5 rounded-full px-4 text-sm font-semibold transition';
@endphp

{{-- Direktori satu kategori dalam dunia beranda (kerangka bersama halaman Kendari Kita): hero, pil kategori, lalu kartu
     lokasi berisi alamat, telepon yang langsung bisa ditekan, "Lihat peta" (halaman detail) dan "Petunjuk arah"
     (Google Maps, tab baru). Bisa dicari menurut nama/alamat. --}}
<div>
  <x-kendari-kita.kerangka judul="Direktori" :aksen="$kategori->nama" :keterangan="$kategori->deskripsi" :href="$href"
    :menu="$menu" :remah="[['Direktori', null], [$kategori->nama, null]]" label-nav="Kategori direktori" :tetangga="false">
    <section aria-labelledby="judul-daftar-lokasi">
      <h2 id="judul-daftar-lokasi" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar lokasi {{ $kategori->nama }}</h2>

      @if ($lokasi->total() || $kata !== '')
        <div class="mb-6 flex flex-col gap-3 lg:mb-8 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
          <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
            <label for="cari-lokasi" class="sr-only">Cari {{ strtolower($kategori->nama) }}</label>
            <x-ikon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
            <input id="cari-lokasi" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
              placeholder="Cari {{ strtolower($kategori->nama) }}: nama atau alamat"
              class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
          </form>
          {{-- Saat kosong, pesan lengkap ada di kartu di bawah; baris ini tinggal diumumkan ke pembaca layar. --}}
          <p aria-live="polite" @class(['text-sm text-slate-600', 'sr-only' => ! $lokasi->total()])>
            @if ($lokasi->total())
              <span class="tabular-nums">{{ $lokasi->total() }}</span> lokasi{{ $kata !== '' ? ' cocok dengan “' . $kata . '”' : '' }}.
            @else
              Tidak ada hasil untuk “{{ $kata }}”.
            @endif
          </p>
        </div>
      @endif

      <ul wire:loading.class="opacity-60" wire:target="cari, gotoPage, nextPage, previousPage"
        class="grid gap-3 transition-opacity sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 lg:gap-5">
        @forelse ($lokasi as $item)
          @php
            $telp = trim((string) $item->telp);
            $adaTelp = $telp !== '' && $telp !== '-';
            $arah = 'https://www.google.com/maps/dir/?api=1&destination=' . $item->latitude . ',' . $item->longitude;
          @endphp
          <li wire:key="lokasi-{{ $item->id }}">
            <article class="flex h-full flex-col rounded-3xl bg-white p-2 ring-1 ring-black/5">
              {{-- Foto lokasi (field "Foto lokasi" di admin); belum ada / berkas hilang: panel krem berikon kategori. --}}
              <a href="{{ $href }}/{{ $item->kodeSamaran() }}" wire:navigate tabindex="-1" aria-hidden="true"
                class="group block overflow-hidden rounded-2xl bg-krem-tua">
                @if (\App\Support\Gambar::ada($item->gambar))
                  <img src="{{ \App\Support\Gambar::kecil($item->gambar, 720) }}" alt="" width="720" height="450" loading="lazy" decoding="async"
                    class="aspect-[16/10] w-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03]" />
                @else
                  {{-- Ponsel (satu kolom): panel tanpa foto lebih pendek supaya daftar tidak memanjang; mulai sm sama dengan foto. --}}
                  <span class="flex aspect-[5/2] items-center justify-center bg-[radial-gradient(circle_at_30%_20%,#F5F3EE,transparent_60%)] text-nthmain/70 sm:aspect-[16/10]">
                    <span class="flex size-16 items-center justify-center rounded-3xl bg-white/80 ring-1 ring-black/5">
                      <x-direktori.ikon :kode="$kategori->icon" class="size-8" />
                    </span>
                  </span>
                @endif
              </a>
              <div class="flex flex-1 flex-col px-3 pb-3 pt-4 lg:px-4 lg:pb-4">
              <h3 class="text-base font-semibold leading-snug lg:text-lg">
                <a href="{{ $href }}/{{ $item->kodeSamaran() }}" wire:navigate class="underline-offset-4 hover:underline">{{ $item->nama }}</a>
              </h3>
              <p class="mt-3 flex gap-2 text-sm leading-relaxed text-slate-700">
                <x-ikon name="map-pin" class="mt-0.5 size-4 shrink-0 text-slate-500" />
                <span>{{ $item->alamat ?: 'Alamat belum tersedia' }}</span>
              </p>
              <p class="mt-2 flex items-center gap-2 text-sm">
                <x-ikon name="phone" class="size-4 shrink-0 text-slate-500" />
                @if ($adaTelp)
                  <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telp) }}" class="inline-flex min-h-8 items-center font-medium text-nthmain underline decoration-nthmain/30 underline-offset-4 hover:decoration-nthmain"><span class="sr-only">Telepon {{ $item->nama }}: </span>{{ $telp }}</a>
                @else
                  <span class="text-slate-500">Telepon belum tersedia</span>
                @endif
              </p>
              <div class="mt-auto flex flex-wrap gap-2 pt-5">
                <a href="{{ $href }}/{{ $item->kodeSamaran() }}" wire:navigate class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                  <x-ikon name="map" class="size-4" /> Detail &amp; peta<span class="sr-only"> {{ $item->nama }}</span>
                </a>
                <a href="{{ $arah }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} text-tinta ring-1 ring-black/10 hover:bg-krem">
                  <x-ikon name="navigation" class="size-4" /> Petunjuk arah<span class="sr-only"> ke {{ $item->nama }} (tab baru)</span>
                </a>
              </div>
              </div>
            </article>
          </li>
        @empty
          <li class="col-span-full rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain">
              <x-direktori.ikon :kode="$kategori->icon" class="size-6" />
            </span>
            @if ($kata !== '')
              <p class="mt-4 text-lg font-semibold">Tidak ada {{ strtolower($kategori->nama) }} yang cocok dengan “{{ $kata }}”</p>
              @if ($kategoriCocok->isNotEmpty())
                <p class="mt-1 text-slate-600">Ditemukan di kategori lain:</p>
                <ul class="mt-4 flex flex-wrap justify-center gap-2">
                  @foreach ($kategoriCocok as $cocok)
                    <li>
                      <a href="/direktori/{{ $cocok['slug'] }}?cari={{ urlencode($kata) }}" wire:navigate
                        class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
                        <x-direktori.ikon :kode="$cocok['icon']" class="size-4" /> {{ $cocok['nama'] }}
                        <span class="rounded-full bg-white/20 px-1.5 text-xs tabular-nums">{{ $cocok['jumlah'] }}</span>
                      </a>
                    </li>
                  @endforeach
                </ul>
              @else
                <p class="mt-1 text-slate-600">Coba nama lain atau sebagian alamat, misalnya nama kelurahan.</p>
              @endif
              <button type="button" wire:click="$set('cari', '')"
                class="mt-5 {{ $kelasTombol }} min-h-11 bg-main px-5 text-white hover:bg-nthmain">Tampilkan semua</button>
            @else
              <p class="mt-4 text-lg font-semibold">Belum ada lokasi di kategori {{ $kategori->nama }}</p>
              <p class="mt-1 text-slate-600">Data kategori ini sedang dilengkapi. Lihat kategori lain:</p>
              @if ($kategoriLain->isNotEmpty())
                <ul class="mt-5 flex flex-wrap justify-center gap-2">
                  @foreach ($kategoriLain as $lain)
                    <li>
                      <a href="/direktori/{{ $lain->slug }}" wire:navigate
                        class="{{ $kelasTombol }} bg-krem font-medium text-tinta ring-1 ring-black/5 hover:ring-nthmain/40">
                        <x-direktori.ikon :kode="$lain->icon" class="size-4 text-nthmain" /> {{ $lain->nama }}
                        <span class="rounded-full bg-white px-1.5 text-xs tabular-nums text-slate-600">{{ $lain->lokasi_count }}</span>
                      </a>
                    </li>
                  @endforeach
                </ul>
              @endif
            @endif
          </li>
        @endforelse
      </ul>

      <div class="mt-10 lg:mt-12">{{ $lokasi->links('pagination.pil', ['satuan' => 'lokasi']) }}</div>
    </section>
  </x-kendari-kita.kerangka>
</div>
