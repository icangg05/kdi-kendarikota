@inject('portal', 'App\Support\PortalData')

@php
  // Urusan yang paling sering dicari warga (PRODUCT.md: pengumuman, agenda, dokumen resmi, lokasi layanan, PPID).
  // `foto` = ilustrasi datar public/img/layanan/{foto}.svg (960x720, palet portal; isi utama di tengah atas karena
  // bagian bawah kartu tertutup gradasi dan teks, dan kartu ponsel memotong sisi kiri-kanan ke 4:5).
  $layanan = [
    ['label' => 'Pengumuman', 'keterangan' => 'Informasi resmi perangkat daerah', 'href' => '/event/pengumuman', 'foto' => 'pengumuman', 'ukuran' => [960, 720]],
    ['label' => 'Agenda', 'keterangan' => 'Jadwal kegiatan pemerintah kota', 'href' => '/event/agenda', 'foto' => 'agenda', 'ukuran' => [960, 720]],
    ['label' => 'Peraturan Daerah', 'keterangan' => 'Perda dan produk hukum kota', 'href' => '/peraturan-daerah', 'foto' => 'perda', 'ukuran' => [960, 720]],
    ['label' => 'Arsip', 'keterangan' => 'Dokumen dan arsip resmi', 'href' => '/arsip', 'foto' => 'arsip', 'ukuran' => [960, 720]],
    ['label' => 'PPID', 'keterangan' => 'Permohonan informasi publik', 'href' => '/ppid', 'foto' => 'ppid', 'ukuran' => [960, 720]],
  ];
  $direktori = $portal->direktori();

  // Kartu ilustrasi: gambar penuh, gradasi navy dari bawah, judul tebal dan keterangan putih di atas gradasi.
  // Rasio 4:5 di ponsel (dua kolom sempit butuh ruang teks), 4:3 mulai sm.
  $kelasKartu = 'group relative isolate block aspect-[4/5] w-full overflow-hidden rounded-[1.75rem] bg-main text-left text-white shadow-[0_18px_40px_-28px_rgb(23_52_84/0.65)] transition duration-300 ease-out hover:-translate-y-0.5 hover:shadow-[0_28px_50px_-26px_rgb(23_52_84/0.7)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[3px] focus-visible:outline-main motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:aspect-[4/3] lg:rounded-[2rem]';
  $kelasFoto = 'absolute inset-0 -z-10 size-full object-cover transition duration-700 ease-out motion-safe:group-hover:scale-[1.04]';
  $kelasGradasi = 'pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-[62%] bg-gradient-to-t from-main from-25% via-main/70 to-transparent';
  $kelasIsi = 'absolute inset-x-0 bottom-0 p-4 sm:p-5 lg:p-7';
  $kelasJudul = 'block text-lg font-bold leading-tight tracking-tight sm:text-2xl lg:text-[2rem]';
  $kelasKeterangan = 'mt-1 block text-xs leading-snug text-white/85 sm:text-sm lg:mt-1.5 lg:text-base';
@endphp

{{-- "Pilih Layanan Anda": jalan pintas ke urusan warga, kartu berilustrasi penuh sesuai urusannya. Direktori
     membuka daftar kategorinya di tempat. --}}
<section id="layanan" aria-labelledby="judul-layanan" class="scroll-mt-24 pb-16 lg:pb-24" x-data="{ direktori: false }">
  <div class="container">
    <x-beranda.judul id="judul-layanan" judul="Pilih" aksen="Layanan Anda"
      keterangan="Urusan yang paling sering dicari warga: pengumuman, agenda, dokumen resmi, alamat layanan, dan permohonan informasi publik." />

    <ul class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-3 lg:gap-5">
      @foreach (array_slice($layanan, 0, 4) as $item)
        <li>
          <a href="{{ $item['href'] }}" wire:navigate class="{{ $kelasKartu }}">
            <img src="{{ asset('img/layanan/' . $item['foto'] . '.svg') }}" alt="" width="{{ $item['ukuran'][0] }}" height="{{ $item['ukuran'][1] }}"
              loading="lazy" decoding="async" class="{{ $kelasFoto }}" />
            <span aria-hidden="true" class="{{ $kelasGradasi }}"></span>
            <span class="{{ $kelasIsi }}">
              <span class="{{ $kelasJudul }}">{{ $item['label'] }}</span>
              <span class="{{ $kelasKeterangan }}">{{ $item['keterangan'] }}</span>
            </span>
          </a>
        </li>
      @endforeach

      @if ($direktori->isNotEmpty())
        <li>
          <button type="button" x-on:click="direktori = !direktori" :aria-expanded="direktori" aria-controls="panel-direktori"
            :class="direktori && 'ring-2 ring-main ring-offset-2 ring-offset-krem'" class="{{ $kelasKartu }}">
            <img src="{{ asset('img/layanan/direktori.svg') }}" alt="" width="960" height="720" loading="lazy" decoding="async" class="{{ $kelasFoto }}" />
            <span aria-hidden="true" class="{{ $kelasGradasi }}"></span>
            <span class="{{ $kelasIsi }}">
              <span class="{{ $kelasJudul }} flex items-center gap-1.5">
                Direktori
                <x-ikon name="chevron-down" ::class="direktori && 'rotate-180'" class="size-5 shrink-0 transition-transform duration-300 lg:size-7" />
              </span>
              <span class="{{ $kelasKeterangan }}">Alamat rumah sakit, sekolah, kantor, dan lainnya</span>
            </span>
          </button>
        </li>
      @endif

      @php($ppid = $layanan[4])
      <li>
        <a href="{{ $ppid['href'] }}" wire:navigate class="{{ $kelasKartu }}">
          <img src="{{ asset('img/layanan/' . $ppid['foto'] . '.svg') }}" alt="" width="{{ $ppid['ukuran'][0] }}" height="{{ $ppid['ukuran'][1] }}"
            loading="lazy" decoding="async" class="{{ $kelasFoto }}" />
          <span aria-hidden="true" class="{{ $kelasGradasi }}"></span>
          <span class="{{ $kelasIsi }}">
            <span class="{{ $kelasJudul }}">{{ $ppid['label'] }}</span>
            <span class="{{ $kelasKeterangan }}">{{ $ppid['keterangan'] }}</span>
          </span>
        </a>
      </li>
    </ul>

    @if ($direktori->isNotEmpty())
      <div id="panel-direktori" x-show="direktori" x-collapse x-cloak>
        <div class="mt-3 rounded-3xl bg-white p-5 ring-1 ring-black/5 lg:p-6">
          <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">Pilih kategori direktori</p>
          <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($direktori as $d)
              <li>
                <a href="/direktori/{{ $d->slug }}" wire:navigate
                  class="inline-flex min-h-10 items-center rounded-full bg-krem px-4 text-sm text-tinta ring-1 ring-black/5 transition hover:bg-main hover:text-white">{{ $d->nama }}</a>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif
  </div>
</section>
