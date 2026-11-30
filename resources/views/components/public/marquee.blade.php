@inject('portal', 'App\Support\PortalData')

@php
  $kalimat = array_values(array_filter(array_map('trim', explode('###', (string) $portal->setelan('teks_berjalan', '')))));
  // Kecepatan baca tetap (±7 karakter/detik), berapa pun panjang teks dari admin.
  $durasi = max(20, (int) round(mb_strlen(implode(' ', $kalimat)) / 7));
@endphp

{{-- Teks berjalan dari Pengaturan (dipisah "###"), hanya di beranda. Gaya remake: pita tipis, teks serif miring.
     Isi digandakan agar putaran tanpa jeda kosong; berhenti saat disentuh/diarahkan kursor, dan diam (teks terbungkus)
     bila pengguna meminta gerak dikurangi (pengaturan perangkat, atau "Hentikan animasi" di panel aksesibilitas:
     lihat data-marquee-* di app.css). --}}
@if ($kalimat)
  <div class="mb-16 border-y border-black/10 bg-white/50 lg:mb-24" role="region" aria-label="Pesan Pemerintah Kota Kendari">
    <div class="group overflow-hidden py-4 motion-reduce:container lg:py-5">
      <div data-marquee-jalur class="flex w-max animate-marquee group-hover:[animation-play-state:paused] group-focus-within:[animation-play-state:paused] motion-reduce:w-auto motion-reduce:animate-none"
        style="animation-duration: {{ $durasi }}s">
        @foreach ([false, true] as $salinan)
          <p @class(['flex shrink-0 items-center font-aksen text-xl italic text-tinta lg:text-[1.65rem]', 'motion-reduce:hidden' => $salinan, 'motion-reduce:flex-wrap motion-reduce:gap-y-1' => ! $salinan])
            @if ($salinan) aria-hidden="true" data-marquee-salinan @else data-marquee-isi @endif>
            @foreach ($kalimat as $teks)
              <span class="whitespace-nowrap px-7 motion-reduce:whitespace-normal motion-reduce:px-0 motion-reduce:pr-6">{{ $teks }}</span>
              <span aria-hidden="true" class="font-sans text-sm not-italic text-darurat motion-reduce:hidden">✦</span>
            @endforeach
          </p>
        @endforeach
      </div>
    </div>
  </div>
@endif
