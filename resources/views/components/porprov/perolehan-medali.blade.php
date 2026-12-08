@props(['data'])

@php
  $medali = \App\Support\Porprov::MEDALI;
  $klasemen = $data['klasemen'];
  // Kab/kota lain disembunyikan admin (rekap panitia terlambat): seksi ini hanya tentang Kota Kendari.
  $lengkap = $data['tampilKontingenLain'];
  $caborKendari = $data['caborKendari'] ?? collect();
  $total = [
    'emas' => $klasemen->sum('emas'),
    'perak' => $klasemen->sum('perak'),
    'perunggu' => $klasemen->sum('perunggu'),
    'total' => $klasemen->sum('total'),
  ];
@endphp

{{-- Seksi beranda: perolehan medali Porprov XV Sultra 2026 (bisa dimatikan dari /admin-porprov).
     Gagasan dari referensi klasemen Porprov Banten & Jabar, disesuaikan tema portal: ubin ringkasan total medali,
     kartu navy Kota Kendari (components/porprov/kartu-tuan-rumah), klasemen berlencana (components/porprov/kartu-klasemen,
     sama dengan halaman /porprov2026). Ringkas dulu (5 teratas + Kota Kendari); seluruh daerah tampil lewat tombol.
     Bila admin menyembunyikan kab/kota lain: tanpa ubin total dan klasemen; di samping kartu Kota Kendari tampil medali
     Kendari per cabor (components/porprov/cabor-kendari). --}}
<section id="perolehan-medali" class="scroll-mt-24 pb-16 lg:scroll-mt-28 lg:pb-24"
  x-data x-init="if (location.hash === '#perolehan-medali') {
    const gulir = () => $el.scrollIntoView();
    document.readyState === 'complete' ? gulir() : window.addEventListener('load', gulir, { once: true });
  }">
  <div class="container">
    <x-beranda.judul judul="Perolehan Medali" aksen="Porprov XV Sultra 2026"
      :keterangan="($lengkap ? 'Klasemen ' . $data['jumlahKontingen'] . ' kabupaten/kota se-Sulawesi Tenggara' : 'Perolehan medali kontingen Kota Kendari') . '. Pertandingan ' . $data['jadwalEvent'] . '.'">
      <x-slot:depan>
        <x-porprov.logo class="w-56 shrink-0 lg:w-60" />
      </x-slot:depan>
      {{-- Status klasemen dan waktu pembaruan: data penting, ditaruh di bawah keterangan (bukan label di atas judul). --}}
      <p class="mt-2 flex items-start gap-2 font-semibold text-tinta">
        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-emerald-500' => $data['sudahDimulai'], 'bg-slate-400' => ! $data['sudahDimulai']]) aria-hidden="true"></span>
        {{ $data['sudahDimulai']
          ? $data['statusLabel'] . ($data['diperbarui'] ? ' · diperbarui ' . $data['diperbarui'] : '')
          : 'Belum dimulai · ' . $data['jadwalEvent'] }}
      </p>
    </x-beranda.judul>

    @if ($data['sudahDimulai'] && $lengkap)
      {{-- Ringkasan medali yang sudah dibagikan ke seluruh kontingen. --}}
      <ul class="mb-4 grid grid-cols-2 gap-3 lg:mb-5 lg:grid-cols-4 lg:gap-4">
        @foreach ([...$medali, 'total' => ['label' => 'Total medali']] as $kunci => $m)
          <li class="flex items-center gap-3 rounded-3xl bg-white p-4 ring-1 ring-black/5 lg:gap-4 lg:p-5">
            @if ($kunci === 'total')
              <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-main text-white lg:size-12">
                <x-ikon name="trophy" class="size-5" />
              </span>
            @else
              <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-b {{ $m['gradien'] }} {{ $m['teks'] }} shadow-[0_2px_6px_rgb(0_0_0/0.15)] ring-2 ring-white lg:size-12">
                <x-ikon name="medal" class="size-5" />
              </span>
            @endif
            <span class="min-w-0">
              <span class="block text-2xl font-semibold leading-none tabular-nums text-tinta lg:text-[1.75rem]">{{ number_format($total[$kunci], 0, ',', '.') }}</span>
              <span class="mt-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">{{ $m['label'] }}</span>
            </span>
          </li>
        @endforeach
      </ul>
    @endif

    {{-- grid-cols-1 + min-w-0: tabel lebar (bergulir sendiri) tidak boleh melebarkan halaman di ponsel. --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
      {{-- Kartu Kota Kendari: peringkat dan komposisi medali Kota Kendari, atau hitung mundur sebelum acara. --}}
      <div @class(['lg:col-span-4' => $data['sudahDimulai'], 'lg:col-span-5' => ! $data['sudahDimulai']])>
        <x-porprov.kartu-tuan-rumah :data="$data" :fase="\App\Support\Porprov::fase()" :tautan="['/porprov2026', $lengkap ? 'Klasemen, jadwal & hasil Kendari' : 'Jadwal & hasil Kendari']" />
      </div>

      @if ($data['sudahDimulai'] && $lengkap)
        <div class="min-w-0 lg:col-span-8">
          <x-porprov.kartu-klasemen :data="$data" :buka="['#perolehan-medali']" kunci="beranda" />
        </div>
      @elseif ($data['sudahDimulai'])
        @if ($caborKendari->isNotEmpty())
          <div class="min-w-0 lg:relative lg:col-span-8">
            <x-porprov.cabor-kendari :cabor-kendari="$caborKendari" :medali="$medali" :status="$data['statusLabel']" />
          </div>
        @endif
      @else
        <div class="lg:col-span-7">
          <div class="flex h-full flex-col justify-center rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:p-8">
            <p class="text-xl font-light leading-snug text-tinta lg:text-2xl">
              Klasemen {{ $data['jumlahKontingen'] }} kab/kota akan tampil di sini begitu medali pertama dibagikan.
            </p>
            <a href="/porprov2026" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-1 self-start text-sm font-semibold text-nthmain hover:underline">
              Lihat jadwal pertandingan <x-ikon name="arrow-right" class="size-4" />
            </a>
          </div>
        </div>
      @endif
    </div>
  </div>
</section>
