<div>
  <div class="mb-4 flex items-end justify-between gap-4">
    <div>
      <h3 class="text-lg font-semibold leading-tight text-tinta">Kendari Kini</h3>
      <p class="mt-0.5 text-sm text-slate-600">Berita terbaru dari portal berita resmi Pemerintah Kota Kendari</p>
    </div>
  </div>

  {{-- Gaya remake: berita pertama besar (kiri), empat berikutnya daftar bergambar kecil (kanan).
       Ponsel: berita pertama tetap besar, sisanya daftar ringkas. --}}
  @if ($memuat)
    <div class="grid gap-4 lg:grid-cols-2" aria-hidden="true">
      <div class="rounded-3xl bg-white p-3 ring-1 ring-black/5">
        <div class="aspect-[4/3] rounded-2xl bg-krem-tua motion-safe:animate-pulse"></div>
        <div class="space-y-2 p-2 pt-4">
          <div class="h-3 w-1/3 rounded bg-krem-tua motion-safe:animate-pulse"></div>
          <div class="h-4 rounded bg-krem-tua motion-safe:animate-pulse"></div>
        </div>
      </div>
      <ul class="divide-y divide-black/5 rounded-3xl bg-white px-4 ring-1 ring-black/5">
        @foreach (range(1, 4) as $i)
          <li class="flex gap-3 py-4">
            <div class="size-20 shrink-0 rounded-xl bg-krem-tua motion-safe:animate-pulse"></div>
            <div class="flex-1 space-y-2 py-1">
              <div class="h-3 w-1/3 rounded bg-krem-tua motion-safe:animate-pulse"></div>
              <div class="h-3.5 rounded bg-krem-tua motion-safe:animate-pulse"></div>
            </div>
          </li>
        @endforeach
      </ul>
    </div>
    <p class="sr-only">Memuat berita terbaru…</p>
  @elseif (empty($berita))
    <div class="rounded-3xl bg-white px-5 py-8 text-center ring-1 ring-black/5">
      <p class="font-semibold text-tinta">Berita belum bisa dimuat</p>
      <p class="mb-4 mt-1 text-sm text-slate-600">Portal berita sedang tidak dapat dihubungi. Coba lagi sebentar.</p>
      <button type="button" wire:click="muatUlang" wire:loading.attr="disabled"
        class="inline-flex min-h-10 items-center gap-2 rounded-full bg-main px-5 text-sm font-semibold text-white transition hover:bg-nthmain disabled:opacity-60">
        <x-ikon name="refresh-ccw" class="size-4" wire:loading.class="motion-safe:animate-spin" /> Muat ulang
      </button>
    </div>
  @else
    @php($utama = $berita[0])
    <div class="grid gap-4 lg:grid-cols-2">
      <article class="group relative flex flex-col rounded-3xl bg-white p-3 ring-1 ring-black/5 transition hover:shadow-[0_18px_40px_-24px_rgb(20_22_27/0.35)]">
        <img src="{{ $utama['gambar'] ?: '/img/kdi-logo.png' }}" alt="" loading="lazy"
          @if ($utama['srcset'] ?? null) srcset="{{ $utama['srcset'] }}" sizes="(min-width: 1200px) 30vw, 90vw" @endif
          class="aspect-[4/3] w-full rounded-2xl bg-krem-tua object-cover object-top" />
        <div class="p-2 pt-4">
          <p class="flex items-center gap-1.5 text-xs font-medium text-slate-600">
            <x-ikon name="clock" class="size-3" />
            <time @isset($utama['waktu']) datetime="{{ $utama['waktu'] }}" @endisset title="{{ $utama['tanggal'] }}">{{ $utama['relatif'] }}</time>
          </p>
          <h4 class="mt-1.5 text-lg font-semibold leading-snug text-tinta">
            <a href="{{ $utama['link'] }}" target="_blank" rel="noopener"
              class="line-clamp-3 after:absolute after:inset-0 after:rounded-3xl group-hover:underline">{{ $utama['judul'] }}<span class="sr-only"> (tab baru)</span></a>
          </h4>
        </div>
      </article>

      @if (count($berita) > 1)
        <ul class="divide-y divide-black/5 rounded-3xl bg-white px-4 ring-1 ring-black/5">
          @foreach (array_slice($berita, 1) as $item)
            <li>
              <article class="group relative flex gap-3 py-4">
                <img src="{{ $item['gambar'] ?: '/img/kdi-logo.png' }}" alt="" loading="lazy"
                  @if ($item['srcset'] ?? null) srcset="{{ $item['srcset'] }}" sizes="80px" @endif
                  class="size-20 shrink-0 rounded-xl bg-krem-tua object-cover object-top" />
                <div class="min-w-0">
                  <p class="flex items-center gap-1.5 text-xs font-medium text-slate-600">
                    <x-ikon name="clock" class="size-3" />
                    <time @isset($item['waktu']) datetime="{{ $item['waktu'] }}" @endisset title="{{ $item['tanggal'] }}">{{ $item['relatif'] }}</time>
                  </p>
                  <h4 class="mt-1 text-[15px] font-semibold leading-snug text-tinta">
                    <a href="{{ $item['link'] }}" target="_blank" rel="noopener"
                      class="line-clamp-3 after:absolute after:inset-0 group-hover:underline">{{ $item['judul'] }}<span class="sr-only"> (tab baru)</span></a>
                  </h4>
                </div>
              </article>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
  @endif

  <a href="https://berita.kendarikota.go.id/category/berita-kendari" target="_blank" rel="noopener"
    class="mt-4 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-nthmain hover:underline">
    Semua berita di portal berita <x-ikon name="external-link" class="size-3.5" />
  </a>
</div>
