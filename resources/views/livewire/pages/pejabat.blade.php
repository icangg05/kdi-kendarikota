{{-- Pejabat pemerintah (selain Wali Kota & Wakil), urut jabatan, 12 per halaman, bisa dicari (nama/jabatan/perangkat
     daerah, ?cari= di URL). Kartu foto seperti baris pejabat di beranda; foto memakai versi kecil WebP dan bisa
     diperbesar ke berkas asli, yang baru diunduh saat diperbesar (siluet placeholder tidak bisa diperbesar). Galeri memakai delegasi selektor, jadi tetap jalan setelah daftar berganti. --}}
<div>
  <x-kendari-kita.kerangka judul="Pejabat" aksen="Pemerintah" :keterangan="$deskripsi" href="/kendari-kita/pejabat-pemerintah">
    <section aria-labelledby="judul-daftar-pejabat" x-data="galeri({ Hash: false })">
      {{-- Sasaran fokus setelah pindah halaman paginasi (pagination/pil): pembaca layar mulai lagi dari daftar. --}}
      <h2 id="judul-daftar-pejabat" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar pejabat</h2>

      <div class="mb-6 flex flex-col gap-3 lg:mb-8 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
        <form role="search" x-on:submit.prevent class="relative w-full lg:max-w-md">
          <label for="cari-pejabat" class="sr-only">Cari pejabat</label>
          <x-ikon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
          <input id="cari-pejabat" type="search" wire:model.live.debounce.350ms="cari" enterkeyhint="search" autocomplete="off"
            placeholder="Cari nama, jabatan, atau dinas"
            class="h-12 w-full rounded-full border-0 bg-white pl-12 pr-4 text-base text-tinta shadow-[0_10px_30px_-22px_rgb(20_22_27/0.4)] ring-1 ring-black/10 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
        </form>

        <p aria-live="polite" class="text-sm text-slate-600">
          @if ($pejabat->total())
            Menampilkan <span class="tabular-nums">{{ $pejabat->firstItem() }}–{{ $pejabat->lastItem() }}</span> dari
            <span class="tabular-nums">{{ $pejabat->total() }}</span> pejabat{{ $kata !== '' ? ' yang cocok' : ', diurutkan menurut jabatan' }}.
          @elseif ($pimpinan->isNotEmpty())
            “{{ $kata }}” ditemukan di profil pimpinan daerah.
          @elseif ($kata !== '')
            Tidak ada hasil untuk “{{ $kata }}”.
          @endif
        </p>
      </div>

      @if ($pimpinan->isNotEmpty())
        <ul aria-label="Pimpinan daerah yang cocok" class="mb-5 grid gap-3 sm:grid-cols-2 lg:mb-6">
          @foreach ($pimpinan as $orang)
            <li wire:key="pimpinan-{{ $orang->id }}">
              <a href="{{ $orang->jabatan_id === 1 ? '/profil/walikota' : '/profil/wakil-walikota' }}" wire:navigate
                class="group flex items-center gap-4 rounded-3xl bg-white p-2 pr-5 ring-1 ring-black/5 transition hover:ring-nthmain/30">
                <img src="{{ \App\Support\Gambar::kecil($orang->foto, 160, 'pejabat') }}" alt=""
                  width="80" height="80" class="size-16 shrink-0 rounded-2xl bg-krem-tua object-cover object-top" />
                <span class="min-w-0 flex-1">
                  <span class="block text-xs font-semibold text-nthmain">{{ $orang->jabatan?->nama }}</span>
                  <span class="block font-semibold leading-snug">{{ $orang->nama }}</span>
                  <span class="block text-xs text-slate-600">Lihat profil</span>
                </span>
                <x-ikon name="arrow-right" class="size-4 shrink-0 text-nthmain transition group-hover:translate-x-0.5" />
              </a>
            </li>
          @endforeach
        </ul>
      @endif

      <ul wire:loading.class="opacity-60" wire:target="cari, gotoPage, nextPage, previousPage"
        class="grid grid-cols-2 gap-3 transition-opacity sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 lg:gap-5">
        @forelse ($pejabat as $item)
          @php($foto = $item->foto ? \App\Support\Gambar::kecil($item->foto, 560) : null)
          <li wire:key="pejabat-{{ $item->id }}">
            <figure class="h-full rounded-3xl bg-white p-2 ring-1 ring-black/5">
              @if ($foto)
                <a href="{{ asset('storage/' . $item->foto) }}" data-fancybox="pejabat"
                  data-caption="{{ $item->nama }}{{ $item->jabatan?->nama ? ' · ' . $item->jabatan->nama : '' }}"
                  class="group block cursor-zoom-in overflow-hidden rounded-2xl bg-krem-tua">
                  <img src="{{ $foto }}" alt="Foto {{ $item->nama }}" width="560" height="700" loading="lazy" decoding="async"
                    class="aspect-[4/5] w-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.04]" />
                </a>
              @else
                <img src="{{ \App\Support\Gambar::bawaan('pejabat') }}" alt="" width="560" height="700" loading="lazy"
                  class="aspect-[4/5] w-full rounded-2xl bg-krem-tua object-cover object-top" />
              @endif
              <figcaption class="px-2 pb-2.5 pt-3 lg:px-2.5">
                <p class="text-sm font-semibold leading-snug lg:text-base">{{ $item->nama }}</p>
                @if ($item->jabatan?->nama)
                  <p class="mt-1 text-xs font-semibold leading-snug text-nthmain lg:text-sm">{{ $item->jabatan->nama }}</p>
                @endif
                @if ($item->opd?->nama && $item->opd->nama !== $item->jabatan?->nama)
                  <p class="mt-0.5 text-xs leading-snug text-slate-600 lg:text-sm">{{ $item->opd->nama }}</p>
                @endif
              </figcaption>
            </figure>
          </li>
        @empty
          <li @class(['col-span-full rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5', 'hidden' => $pimpinan->isNotEmpty()])>
            @if ($kata !== '')
              <p class="text-lg font-semibold">Tidak ada pejabat yang cocok dengan “{{ $kata }}”</p>
              <p class="mt-1 text-slate-600">Coba kata lain, misalnya nama dinas atau jabatan seperti “Kepala Dinas”.</p>
              <button type="button" wire:click="$set('cari', '')"
                class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-full bg-main px-5 text-sm font-semibold text-white transition hover:bg-nthmain">
                Tampilkan semua pejabat
              </button>
            @else
              <p class="text-slate-600">Data pejabat belum tersedia.</p>
            @endif
          </li>
        @endforelse
      </ul>

      <div class="mt-10 lg:mt-12">{{ $pejabat->links('pagination.pil', ['satuan' => 'pejabat']) }}</div>
    </section>
  </x-kendari-kita.kerangka>
</div>
