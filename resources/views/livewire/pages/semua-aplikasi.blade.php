{{-- Aplikasi layanan (/aplikasi, menu Direktori) dalam dunia beranda: kerangka setinggi halaman Direktori lain (bukan
     ringkas, supaya hero tidak melompat saat berpindah pil) dengan pil Direktori, pencarian
     pil dengan jumlah hasil, kisi kartu 3 kolom × 5 baris per halaman (<x-public.kartu-aplikasi>: logo, nama, deskripsi
     singkat), paginasi ringkas, keadaan kosong & tanpa hasil. Seksi "Aplikasi layanan" bawaan kerangka dimatikan karena
     halaman ini sendiri daftarnya. --}}
@inject('portal', 'App\Support\PortalData')
<div>
  <x-kendari-kita.kerangka judul="Aplikasi Layanan" aksen="Pemkot Kendari"
    keterangan="Aplikasi dan situs layanan resmi untuk warga dan aparatur Kota Kendari."
    href="/aplikasi" :menu="$portal->menuDirektori()" :remah="[['Direktori', null], ['Aplikasi Layanan', null]]" label-nav="Kategori direktori"
    :tetangga="false" :portal-aplikasi="false">
    <div class="mb-8 flex flex-col gap-3 lg:mb-10 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
      <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
        <label for="cari-aplikasi" class="sr-only">Cari nama aplikasi</label>
        <x-ikon name="search" wire:loading.remove wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
        <x-ikon name="loader2" wire:loading wire:target="cari" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 animate-spin text-nthmain" />
        <input id="cari-aplikasi" type="search" wire:model.live.debounce.300ms="cari" enterkeyhint="search" autocomplete="off" placeholder="Cari aplikasi, mis. PBB, PPDB, absensi"
          class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
      </form>
      <p aria-live="polite" class="text-sm text-slate-600">
        @if ($kata !== '')
          <span class="font-semibold tabular-nums text-tinta">{{ $aplikasi->total() }}</span> dari {{ $total }} aplikasi cocok dengan “{{ $kata }}”
          · <button type="button" wire:click="$set('cari', '')" class="font-semibold text-nthmain underline-offset-4 hover:underline">Hapus pencarian</button>
        @else
          <span class="font-semibold tabular-nums text-tinta">{{ $total }}</span> aplikasi · aplikasi luar dibuka di tab baru
        @endif
      </p>
    </div>

    <section aria-labelledby="judul-daftar-aplikasi">
      <h2 id="judul-daftar-aplikasi" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar aplikasi layanan</h2>
      <div wire:loading.class="opacity-60" wire:target="cari, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($aplikasi->isNotEmpty())
          <ul class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 sm:gap-3 lg:grid-cols-3 lg:gap-4">
            @foreach ($aplikasi as $item)
              <li wire:key="aplikasi-{{ $item->id }}"><x-public.kartu-aplikasi :aplikasi="$item" /></li>
            @endforeach
          </ul>
        @else
          <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon :name="$kata !== '' ? 'search' : 'layout-panel-top'" class="size-6" /></span>
            <p class="mt-4 text-balance text-lg font-semibold">{{ $kata !== '' ? 'Tidak ada aplikasi yang cocok dengan “' . $kata . '”' : 'Belum ada aplikasi yang terdaftar' }}</p>
            @if ($kata !== '')
              <p class="mx-auto mt-1 max-w-md text-slate-600">Coba kata lain, atau nama singkat aplikasinya.</p>
              <button type="button" wire:click="$set('cari', '')" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-main px-5 text-sm font-semibold text-white hover:bg-nthmain">Hapus pencarian</button>
            @endif
          </div>
        @endif
      </div>
      <div class="mt-10 lg:mt-12">{{ $aplikasi->links('pagination.pil', ['satuan' => 'aplikasi']) }}</div>
    </section>
  </x-kendari-kita.kerangka>
</div>
