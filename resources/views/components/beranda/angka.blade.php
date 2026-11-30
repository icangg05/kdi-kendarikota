@props(['indikator'])

{{-- "Kota Kendari Dalam Angka" (gaya remake, sama dengan seksi jumlah data portal sebelumnya): indikator resmi kota
     (kelola di /admin/indikator) dalam kartu putih membulat. Nama indikator di atas, nilai dan periode didorong ke dasar
     kartu supaya sejajar walau nama indikatornya dua-tiga baris. Sumber disebut di keterangan judul
     (PRODUCT.md, "Resmi berarti akurat"). --}}
@if ($indikator->isNotEmpty())
  <section aria-labelledby="judul-angka" class="py-16 lg:py-24">
    <div class="container">
      <x-beranda.judul id="judul-angka" judul="Kota Kendari" aksen="Dalam Angka"
        :keterangan="'Indikator pembangunan, ekonomi, dan kesejahteraan Kota Kendari menurut data resmi terbaru. Sumber: ' . $indikator->pluck('sumber')->unique()->join(', ') . '.'" />

      <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 lg:gap-4">
        @foreach ($indikator as $i)
          <div class="flex h-full flex-col rounded-3xl bg-white/70 p-5 ring-1 ring-black/5">
            <dt class="text-[11px] font-semibold uppercase leading-snug tracking-[0.14em] text-slate-500">{{ $i->label }}</dt>
            <dd class="mt-auto whitespace-nowrap pt-4 text-4xl font-light tabular-nums tracking-tight text-tinta lg:text-[2.75rem]">
              {{ $i->nilai }}@if ($i->satuan)<span class="ml-0.5 text-[0.6em] text-slate-500">{{ $i->satuan }}</span>@endif
            </dd>
            <dd class="mt-2 text-xs leading-snug text-slate-600">{{ $i->periode }}</dd>
          </div>
        @endforeach
      </dl>
    </div>
  </section>
@endif
