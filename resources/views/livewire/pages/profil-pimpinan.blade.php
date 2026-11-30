@php
  $aksen = $href === '/profil/walikota' ? 'Wali Kota' : 'Wakil Wali Kota';
  // Potret memakai versi kecil WebP (App\Support\Gambar): berkas aslinya sampai ±3000px / 1,3 MB.
  $foto = $data?->foto ? \App\Support\Gambar::kecil($data->foto, 960) : null;
  // Lightbox membuka berkas asli: baru diunduh bila pengguna memperbesar foto.
  $fotoBesar = \App\Support\Gambar::ada($data?->foto) ? asset('storage/' . $data->foto) : null;
  $biodata = $data?->keterangan;
  // Isi dari editor admin bisa berupa "<p>-</p>" atau spasi saja: dianggap belum ada.
  $kosong = in_array(trim(html_entity_decode(strip_tags((string) $biodata)), " \u{A0}\t\n\r-"), ['', '-'], true);
@endphp

{{-- Profil Wali Kota / Wakil Wali Kota: tata letak section pimpinan beranda (potret 4:5 yang bisa diperbesar, nama dan
     biodata). Ponsel: nama dulu, lalu potret, lalu biodata, supaya nama terlihat tanpa menggulir. Desktop: potret di
     kiri membentang dua baris. Tautan ke pasangan pimpinan dan Visi & Misi ada di kartu Sebelumnya/Berikutnya. --}}
<div>
  <x-kendari-kita.kerangka judul="Profil" :aksen="$aksen" :keterangan="$deskripsi" :href="$href">
    @if ($data)
      <div class="grid gap-x-12 gap-y-6 lg:grid-cols-12 lg:grid-rows-[auto_1fr]" x-data="galeri({ Hash: false })">
        <div class="lg:col-span-7 lg:col-start-6 lg:row-start-1 lg:pt-4">
          <h2 class="text-balance text-[1.75rem] font-normal leading-[1.1] tracking-tight lg:text-[2.5rem]">{{ $data->nama }}</h2>
          <p class="mt-2 text-sm font-semibold text-nthmain lg:text-base">
            {{ $data->jabatan?->nama ?? $aksen }} Kendari
            @if ($data->tahun_periode)
              <span class="font-normal text-slate-600">· Periode <span class="tabular-nums">{{ $data->tahun_periode }}</span></span>
            @endif
          </p>
        </div>

        <figure class="mx-auto w-full max-w-xs sm:max-w-sm lg:col-span-5 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:max-w-none">
          @if ($foto)
            <a href="{{ $fotoBesar }}" data-fancybox="pimpinan" data-caption="{{ $data->nama }}{{ $data->jabatan?->nama ? ' · ' . $data->jabatan->nama : '' }}"
              class="group block cursor-zoom-in overflow-hidden rounded-[2rem] bg-gradient-to-b from-white to-krem-tua ring-1 ring-black/5">
              <img src="{{ $foto }}" alt="Foto {{ $data->nama }}" width="960" height="1200" fetchpriority="high" decoding="async"
                class="aspect-[4/5] w-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.03]" />
            </a>
          @else
            <img src="{{ \App\Support\Gambar::bawaan('pejabat') }}" alt="" class="aspect-[4/5] w-full rounded-[2rem] bg-krem-tua object-cover object-top ring-1 ring-black/5" />
          @endif
        </figure>

        <section aria-labelledby="judul-biodata" class="lg:col-span-7 lg:col-start-6 lg:row-start-2">
          @if ($kosong)
            <h3 id="judul-biodata" class="sr-only">Biodata</h3>
            <p class="rounded-2xl bg-krem-tua/70 px-4 py-3 text-sm text-slate-600">Biodata lengkap belum tersedia.</p>
          @else
            <div class="rounded-[2rem] bg-white px-5 py-7 ring-1 ring-black/5 sm:px-8 lg:px-10 lg:py-9">
              <h3 id="judul-biodata" class="text-lg font-semibold">Biodata</h3>
              <div class="prose prose-slate mt-3 max-w-none prose-p:text-slate-700 prose-strong:text-tinta prose-li:marker:text-nthmain">{!! $biodata !!}</div>
            </div>
          @endif
        </section>
      </div>
    @else
      <p class="mx-auto max-w-3xl rounded-[2rem] bg-white px-6 py-10 text-center text-slate-600 ring-1 ring-black/5">Data pimpinan belum tersedia.</p>
    @endif
  </x-kendari-kita.kerangka>
</div>
