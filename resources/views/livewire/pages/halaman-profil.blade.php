@php
  // Judul hero: kata penekanan (serif miring) dipisah dari kata depan, seperti judul beranda. Titik penutup hanya
  // pada nama tempat ("Kota Kendari."), sama dengan beranda.
  [$depan, $aksen] = match ($href) {
    '/profil/sejarah-kota-kendari' => ['Sejarah', 'Kota Kendari.'],
    '/profil/visi-misi' => ['Visi &', 'Misi'],
    default => ['Ruang', 'Lingkup'],
  };
  $isi = $ruangLingkup ? $data?->konten : $data?->isi;
  // Isi dari editor admin bisa berupa "<p>-</p>" atau spasi saja: dianggap kosong.
  $kosong = in_array(trim(html_entity_decode(strip_tags((string) $isi)), " \u{A0}\t\n\r-"), ['', '-'], true);
@endphp

{{-- Sejarah, Visi & Misi, Ruang Lingkup: artikel satu kolom (±68 karakter per baris) di atas kertas putih. --}}
<div>
  <x-kendari-kita.kerangka :judul="$depan" :aksen="$aksen" :keterangan="$deskripsi" :href="$href" sempit>
    <article class="mx-auto max-w-3xl">
      @if ($ruangLingkup && $data && ($data->sampul || $data->tanggal_publish))
        <header class="mb-6 lg:mb-8">
          @if ($data->tanggal_publish)
            <p class="flex items-center gap-1.5 text-sm text-slate-600">
              <x-ikon name="calendar" class="size-4" />
              Diterbitkan <time datetime="{{ $data->tanggal_publish }}">{{ \Illuminate\Support\Carbon::parse($data->tanggal_publish)->locale('id')->translatedFormat('j F Y') }}</time>
            </p>
          @endif
          @if ($data->sampul)
            {{-- Rasio bebas (mis. spanduk 595×161): tampil utuh, tidak dipotong dan tidak diperbesar melebihi ukuran
                 aslinya; bingkai selebar kolom. Ukuran asli dipasang supaya halaman tidak bergeser saat gambar dimuat. --}}
            @php($ukuranSampul = \App\Support\Gambar::ada($data->sampul) ? @getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path($data->sampul)) : false)
            <div class="mt-4 overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5">
              <img src="{{ \App\Support\Gambar::url($data->sampul, 'sampul') }}" alt="Sampul {{ $data->judul }}"
                @if ($ukuranSampul) width="{{ $ukuranSampul[0] }}" height="{{ $ukuranSampul[1] }}" @endif
                class="mx-auto block h-auto max-h-[36rem] w-auto max-w-full" />
            </div>
          @endif
        </header>
      @endif

      <div class="rounded-[2rem] bg-white px-5 py-8 ring-1 ring-black/5 sm:px-10 sm:py-12 lg:px-14 lg:py-14">
        @if ($kosong)
          <p class="text-slate-600">Isi halaman ini belum tersedia.</p>
        @else
          <div class="prose prose-slate max-w-none prose-headings:font-semibold prose-headings:tracking-tight prose-headings:text-tinta prose-p:text-slate-700 prose-a:text-nthmain prose-a:underline-offset-4 prose-strong:text-tinta prose-li:text-slate-700 prose-li:marker:text-nthmain lg:prose-lg">
            {!! $isi !!}
          </div>
        @endif
      </div>
    </article>
  </x-kendari-kita.kerangka>
</div>
