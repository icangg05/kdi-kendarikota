@inject('portal', 'App\Support\PortalData')

@php
  $kategori = $lokasi->direktori;
  $hrefKategori = $kategori ? '/direktori/' . $kategori->slug : '/';
  $menu = $portal->menuDirektori();
  $koordinat = $lokasi->latitude . ',' . $lokasi->longitude;
  $peta = 'https://maps.google.com/maps?hl=id&q=' . $koordinat . '(' . rawurlencode($lokasi->nama) . ')&z=16&output=embed';
  $arah = 'https://www.google.com/maps/dir/?api=1&destination=' . $koordinat;
  $bukaPeta = 'https://www.google.com/maps/search/?api=1&query=' . $koordinat;
  $telp = trim((string) $lokasi->telp);
  $adaTelp = $telp !== '' && $telp !== '-';
  $kelasTombol = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition';
  $teksBagikan = $lokasi->nama . ($lokasi->alamat ? ' — ' . $lokasi->alamat : '');
@endphp

{{-- Detail lokasi direktori dalam dunia beranda. Ponsel: kartu informasi + aksi (petunjuk arah, telepon, bagikan) tampil
     lebih dulu, lalu peta. Desktop: peta di kiri, kartu informasi di kanan. Peta dimuat otomatis di semua ukuran.
     Lalu lokasi lain di kategori yang sama. --}}
<div>
  <x-kendari-kita.kerangka :judul="$lokasi->nama" :keterangan="$kategori?->nama ? $kategori->nama . ' · Kota Kendari' : null" :href="$hrefKategori"
    :menu="$menu" :remah="[['Direktori', null], [$kategori?->nama ?? 'Direktori', $hrefKategori], [$lokasi->nama, null]]"
    label-nav="Kategori direktori" :tetangga="false" arus="true" :gambar="$lokasi->gambar">
    <div class="grid gap-5 lg:grid-cols-12 lg:gap-8">
      <section aria-labelledby="judul-info-lokasi" x-data="galeri({ Hash: false })" class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:order-2 lg:col-span-5 lg:p-8">
        @if (\App\Support\Gambar::ada($lokasi->gambar))
          {{-- Foto lokasi utuh (hero memakainya sebagai latar gelap); bisa diperbesar. --}}
          <a href="{{ asset('storage/' . $lokasi->gambar) }}" data-fancybox="lokasi" data-caption="{{ $lokasi->nama }}"
            class="group -mx-2 -mt-2 mb-5 block cursor-zoom-in overflow-hidden rounded-[1.5rem] bg-krem-tua lg:-mx-4 lg:-mt-4">
            <img src="{{ \App\Support\Gambar::kecil($lokasi->gambar, 960) }}" alt="Foto {{ $lokasi->nama }}" width="960" height="600" decoding="async"
              class="aspect-[16/10] w-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03]" />
          </a>
        @endif
        <h2 id="judul-info-lokasi" class="text-xl font-semibold leading-snug lg:text-2xl">Informasi lokasi</h2>

        <dl class="mt-4 divide-y divide-black/[0.06] text-sm">
          <div class="py-3 sm:flex sm:gap-3">
            <dt class="mb-1 flex shrink-0 items-center gap-2 text-slate-500 sm:mb-0 sm:w-24"><x-ikon name="map-pin" class="size-4" /> Alamat</dt>
            <dd class="text-base leading-relaxed text-tinta sm:text-sm">{{ $lokasi->alamat ?: 'Belum tersedia' }}</dd>
          </div>
          <div class="py-3 sm:flex sm:items-center sm:gap-3">
            <dt class="mb-1 flex shrink-0 items-center gap-2 text-slate-500 sm:mb-0 sm:w-24"><x-ikon name="phone" class="size-4" /> Telepon</dt>
            <dd>
              @if ($adaTelp)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telp) }}" class="inline-flex min-h-8 items-center text-base font-medium text-nthmain underline decoration-nthmain/30 underline-offset-4 hover:decoration-nthmain sm:text-sm">{{ $telp }}</a>
              @else
                <span class="text-slate-500">Belum tersedia</span>
              @endif
            </dd>
          </div>
        </dl>

        <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
          <a href="{{ $arah }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
            <x-ikon name="route" class="size-4" /> Petunjuk arah<span class="sr-only"> (Google Maps, tab baru)</span>
          </a>
          @if ($adaTelp)
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telp) }}" class="{{ $kelasTombol }} text-tinta ring-1 ring-black/10 hover:bg-krem">
              <x-ikon name="phone" class="size-4" /> Telepon<span class="sr-only"> {{ $lokasi->nama }}</span>
            </a>
          @endif
          {{-- Bagikan: menu bagikan bawaan ponsel bila ada (mis. kirim ke WhatsApp/ojek), selain itu salin tautan peta. --}}
          <button type="button" x-data="{ tersalin: false }"
            x-on:click="const data = { title: @js($lokasi->nama), text: @js($teksBagikan), url: @js($bukaPeta) };
              typeof gtag === 'function' && gtag('event', 'share', { method: navigator.share ? 'menu_bagikan' : 'salin_tautan', content_type: 'lokasi', item_id: location.pathname });
              if (navigator.share) { navigator.share(data).catch(() => {}) }
              else { navigator.clipboard?.writeText(data.text + ' ' + data.url).then(() => { tersalin = true; setTimeout(() => tersalin = false, 2500) }) }"
            class="{{ $kelasTombol }} text-tinta ring-1 ring-black/10 hover:bg-krem">
            <x-ikon name="share-2" class="size-4" x-show="!tersalin" />
            <x-ikon name="check" class="size-4 text-emerald-700" x-show="tersalin" x-cloak />
            <span aria-live="polite" x-text="tersalin ? 'Tautan disalin' : 'Bagikan lokasi'">Bagikan lokasi</span>
          </button>
        </div>
      </section>

      {{-- Peta Google Maps dimuat otomatis di semua ukuran layar (loading="lazy": diunduh saat mendekati layar). --}}
      <div class="overflow-hidden rounded-[2rem] bg-krem-tua ring-1 ring-black/5 lg:order-1 lg:col-span-7">
        <iframe src="{{ $peta }}" title="Peta lokasi {{ $lokasi->nama }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
          class="block aspect-[4/3] w-full border-0 lg:aspect-auto lg:h-full lg:min-h-[30rem]" allowfullscreen></iframe>
      </div>
    </div>

    @if ($lainnya->isNotEmpty())
      <section aria-labelledby="judul-lokasi-lain" class="mt-12 lg:mt-16">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-2 lg:mb-5">
          <h2 id="judul-lokasi-lain" class="text-2xl font-light tracking-tight lg:text-[2rem]">
            {{ $kategori?->nama }} <span class="font-aksen italic text-slate-500">lainnya</span>
          </h2>
          <a href="{{ $hrefKategori }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
            Semua {{ strtolower($kategori?->nama ?? 'lokasi') }} <span class="tabular-nums">({{ $jumlahLokasi }})</span> <x-ikon name="arrow-right" class="size-4" />
          </a>
        </div>
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          @foreach ($lainnya as $item)
            <li>
              <a href="{{ $hrefKategori }}/{{ $item->kodeSamaran() }}" wire:navigate
                class="group flex h-full items-start gap-3 rounded-3xl bg-white p-4 ring-1 ring-black/5 transition hover:ring-nthmain/30 lg:p-5">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-krem text-nthmain">
                  <x-direktori.ikon :kode="$kategori?->icon" class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block font-semibold leading-snug group-hover:underline">{{ $item->nama }}</span>
                  <span class="mt-0.5 line-clamp-2 block text-xs leading-snug text-slate-600">{{ $item->alamat }}</span>
                </span>
                <x-ikon name="arrow-right" class="mt-1 size-4 shrink-0 text-nthmain transition group-hover:translate-x-0.5" />
              </a>
            </li>
          @endforeach
        </ul>
      </section>
    @endif
  </x-kendari-kita.kerangka>
</div>
