@props([
  'video',              // App\Models\Youtube
  'ukuran' => 'sedang', // besar (video utama beranda) | sedang (halaman Video Kegiatan) | kecil (ubin beranda)
  'isi' => false,       // true: sampul mengisi tinggi sel (ubin beranda desktop yang meregang)
])

{{-- Kartu video kegiatan, dipakai beranda & halaman Video Kegiatan. Tanggal unggah dan judul berada di dalam sampul,
     menempel di bawah, di atas tirai gradasi hitam (hampir pekat di bawah, bening di atas) supaya teks putih tetap terbaca
     walau pratinjau YouTube penuh warna dan tulisan. Deskripsi tidak di kartu: tampil di modal pemutar (<x-video.pemutar>)
     seperti halaman tonton YouTube. Tombol putar di tengah
     untuk video utama di desktop, di pojok kanan atas untuk kartu lain dan di ponsel supaya tidak menabrak teks. Klik membuka
     pemutar di modal milik induk (variabel Alpine `putar`, `judul`, `tanggal`, `deskripsi`). --}}
@use('App\Support\Waktu')
@php
  $judul = $video->judulTampil();
  $besar = $ukuran === 'besar';
  $kecil = $ukuran === 'kecil';
  $tanggal = $video->tanggal ? 'Diunggah ' . Waktu::lengkap($video->tanggal, false) : '';
@endphp

<button type="button" x-on:click="putar = @js($video->link); judul = @js($judul); tanggal = @js($tanggal); deskripsi = @js((string) $video->deskripsi)" aria-haspopup="dialog"
  {{ $attributes->class([
    'group relative isolate block w-full overflow-hidden bg-tinta text-left ring-1 ring-black/[0.06] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_22px_44px_-26px_rgb(20_22_27/0.55)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain focus-visible:ring-offset-2 focus-visible:ring-offset-krem motion-reduce:hover:translate-y-0',
    'rounded-[1.75rem]' => ! $kecil,
    'rounded-[1.35rem]' => $kecil,
  ]) }}>
  <img src="https://i.ytimg.com/vi/{{ $video->link }}/{{ $kecil ? 'mqdefault' : 'hqdefault' }}.jpg" alt="" loading="lazy" width="480" height="270"
    @class(['aspect-video w-full object-cover transition duration-500 motion-safe:group-hover:scale-[1.03]', 'lg:aspect-auto lg:h-full' => $isi]) />

  {{-- Tirai gelap dari bawah: dasar teks hampir hitam, memudar ke atas. --}}
  <span aria-hidden="true" @class([
    'pointer-events-none absolute inset-0 bg-gradient-to-t from-black/90 to-transparent transition-opacity',
    'via-black/55 via-35% to-75%' => ! $kecil,
    'via-black/60 via-45% to-90%' => $kecil,
  ])></span>

  <span aria-hidden="true" @class([
    'absolute flex items-center justify-center rounded-full bg-white/90 text-tinta shadow-[0_10px_30px_-8px_rgb(0_0_0/0.6)] backdrop-blur transition motion-safe:group-hover:scale-105',
    'right-3 top-3 size-12 lg:inset-x-0 lg:top-[34%] lg:mx-auto lg:size-16 lg:-translate-y-1/2' => $besar,
    'right-3 top-3 size-11' => $ukuran === 'sedang',
    'right-2 top-2 size-8 lg:right-2.5 lg:top-2.5 lg:size-9' => $kecil,
  ])>
    <x-ikon name="play" @class(['fill-current', 'ml-1 size-5 lg:size-6' => $besar, 'ml-0.5 size-4' => $ukuran === 'sedang', 'ml-0.5 size-3.5' => $kecil]) />
  </span>

  <span @class([
    'absolute inset-x-0 bottom-0 block text-white',
    'p-5 lg:p-7' => $besar,
    'p-4' => $ukuran === 'sedang',
    'p-2.5 lg:p-3.5' => $kecil,
  ])>
    @if ($video->tanggal)
      <time datetime="{{ $video->tanggal->toDateString() }}" @class([
        'block font-medium text-white/75',
        'text-xs lg:text-sm' => $besar, 'text-xs' => $ukuran === 'sedang', 'text-[10px] lg:text-[11px]' => $kecil,
      ])>{{ $kecil ? $video->tanggal->locale('id')->translatedFormat('j M Y') : Waktu::lengkap($video->tanggal, false) }}</time>
    @endif
    <span @class([
      'mt-1 text-pretty font-semibold leading-snug [text-shadow:0_1px_12px_rgb(0_0_0/0.45)]',
      'line-clamp-2' => ! $kecil,
      'text-lg lg:text-2xl' => $besar,
      'text-base' => $ukuran === 'sedang',
      // Ubin beranda (video ke-2 s.d. 5): satu baris di ponsel supaya sampul sempit tidak penuh teks, dua baris di desktop.
      'mt-0.5 line-clamp-1 text-xs lg:line-clamp-2 lg:text-sm' => $kecil,
    ])>{{ $judul }}</span>
    <span class="sr-only">, putar video</span>
  </span>
</button>
