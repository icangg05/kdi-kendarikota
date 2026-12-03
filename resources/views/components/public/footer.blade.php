@inject('portal', 'App\Support\PortalData')

@php
  $tautanCepat = [
    'Beranda' => '/',
    'Sejarah' => '/profil/sejarah-kota-kendari',
    'Visi & Misi' => '/profil/visi-misi',
    'Agenda' => '/event/agenda',
    'Pengumuman' => '/event/pengumuman',
    'Video Kegiatan' => '/event/video',
    'Aplikasi Layanan' => '/aplikasi',
    'Statistik' => '/statistik',
    'Laporan Keuangan' => '/laporan-keuangan',
  ];
  $tautanLuar = [
    'Indonesia.go.id' => 'https://indonesia.go.id',
    'Komdigi RI' => 'https://www.komdigi.go.id',
    'Kemendagri' => 'https://www.kemendagri.go.id',
    'Provinsi Sultra' => 'https://www.sultraprov.go.id',
    'Lapor!' => 'https://www.lapor.go.id',
  ];
  $telepon = $portal->setelan('no_hp_dinas');
  $email = $portal->adminEmail();
  $kelasLabel = 'text-[11px] font-semibold uppercase tracking-[0.16em] text-white/55';
  $urlSurvei = config('menu.survei_kepuasan');
@endphp

{{-- Footer (semua halaman publik): tata letak remake, warna tetap biru navy portal (main #173454).
     Paling atas ajakan Survei Kepuasan Masyarakat (dulu tombol melayang), lalu merek dan kontak, tautan cepat, portal
     terkait. Isinya dari Pengaturan admin (alamat, telepon, media sosial) dan email admin. --}}
<footer class="bg-main text-white">
  <div class="container pb-12 pt-12 lg:pb-16 lg:pt-16">
    @if ($urlSurvei)
      <div x-data="{ survei: false }"
        class="mb-12 flex flex-col gap-5 rounded-[2rem] bg-white/[0.07] p-6 ring-1 ring-white/10 sm:flex-row sm:items-center sm:justify-between lg:mb-16 lg:p-8">
        <div class="flex items-start gap-4">
          <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white text-main">
            <x-ikon name="clipboard-check" class="size-6" />
          </span>
          <div>
            <p class="text-xl font-light leading-tight lg:text-2xl">
              Bagaimana layanan kami? <span class="font-aksen italic text-white/75">Nilai di sini.</span>
            </p>
            <p class="mt-1 max-w-xl text-sm text-white/70">Isi Survei Kepuasan Masyarakat (SPBE). Hanya beberapa menit, dan masukan Anda membantu kami memperbaiki layanan.</p>
          </div>
        </div>
        <button type="button" x-on:click="survei = true" aria-haspopup="dialog"
          class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full bg-white px-6 text-sm font-semibold text-main transition hover:bg-krem focus-visible:outline-white">
          <x-ikon name="clipboard-check" class="size-4" /> Isi Survei Kepuasan
        </button>

        {{-- Iframe baru dibuat saat dialog dibuka (x-if); referrerpolicy="origin": situs survei memeriksa asal = https://kendarikota.go.id. --}}
        <x-dialog buka="survei" malas lebar="max-w-3xl" class="!gap-0 overflow-hidden !p-0 text-slate-900">
          <div class="flex items-center justify-between gap-3 border-b px-5 py-3 pr-12">
            <h2 class="text-base font-bold text-main">Survei Kepuasan Masyarakat</h2>
            <a href="{{ $urlSurvei }}" target="_blank" rel="noopener" referrerpolicy="origin"
              class="inline-flex items-center gap-1 whitespace-nowrap text-xs text-nthmain hover:underline">
              <x-ikon name="external-link" class="size-3.5" /> Buka di tab baru
            </a>
          </div>
          <template x-if="survei">
            <iframe src="{{ $urlSurvei }}" title="Survei Kepuasan Masyarakat" referrerpolicy="origin" loading="lazy"
              class="block h-[75vh] w-full bg-white lg:h-[80vh]"></iframe>
          </template>
        </x-dialog>
      </div>
    @endif

    <div class="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-12 lg:gap-10">
      <div class="sm:col-span-2 lg:col-span-5">
        <img src="/img/logo.svg" alt="Logo Pemerintah Kota Kendari" class="w-44 lg:w-52" width="476" height="86" loading="lazy" />
        <p class="mt-6 max-w-sm text-[1.65rem] font-light leading-tight tracking-tight">
          Pemerintah Kota Kendari, <span class="font-aksen italic text-white/70">Sulawesi Tenggara.</span>
        </p>

        <p class="{{ $kelasLabel }} mt-8">Kantor pusat</p>
        <p class="mt-2 max-w-sm text-sm leading-relaxed text-white/75">{{ $portal->setelan('alamat', '-') }}</p>

        <ul class="mt-5 space-y-1 text-sm">
          @if ($email)
            <li>
              <a href="mailto:{{ $email }}" class="inline-flex min-h-8 items-center gap-2 break-all text-white/85 hover:text-white hover:underline focus-visible:outline-white">
                <x-ikon name="mail" class="size-4 shrink-0 text-white/50" /> {{ $email }}
              </a>
            </li>
          @endif
          @if ($telepon)
            <li>
              <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telepon) }}" class="inline-flex min-h-8 items-center gap-2 text-white/85 hover:text-white hover:underline focus-visible:outline-white">
                <x-ikon name="phone" class="size-4 text-white/50" /> {{ $telepon }}
              </a>
            </li>
          @endif
          <li>
            <a href="tel:112" class="inline-flex min-h-8 items-center gap-2 font-semibold text-[#FF8A8C] hover:underline focus-visible:outline-white">
              <x-ikon name="phone" class="size-4" /> 112 · darurat, bebas pulsa
            </a>
          </li>
        </ul>

        <p class="{{ $kelasLabel }} mt-8">Media sosial</p>
        <div class="mt-3 flex items-center gap-2">
          @foreach (['facebook' => 'fb', 'instagram' => 'ig', 'youtube' => 'yt'] as $ikon => $slug)
            <a target="_blank" rel="noopener" href="{{ $portal->setelan($slug, '#') }}" aria-label="{{ ucfirst($ikon) }} Pemerintah Kota Kendari (tab baru)"
              class="flex size-10 items-center justify-center rounded-full bg-white/10 transition hover:bg-white hover:text-main focus-visible:outline-white">
              <x-ikon :name="$ikon" class="size-[18px]" />
            </a>
          @endforeach
        </div>
      </div>

      <nav aria-label="Tautan cepat" class="lg:col-span-3">
        <p class="{{ $kelasLabel }}">Tautan cepat</p>
        <ul class="mt-4 space-y-1 text-sm">
          @foreach ($tautanCepat as $label => $url)
            <li>
              <a href="{{ $url }}" wire:navigate class="group inline-flex min-h-9 items-center gap-2.5 text-white/80 hover:text-white focus-visible:outline-white">
                <span aria-hidden="true" class="size-1 rounded-full bg-white/40 transition group-hover:bg-white"></span> {{ $label }}
              </a>
            </li>
          @endforeach
        </ul>
      </nav>

      <div class="lg:col-span-4">
        <nav aria-label="Portal terkait">
          <p class="{{ $kelasLabel }}">Portal terkait</p>
          <ul class="mt-4 flex flex-wrap gap-2 text-sm">
            @foreach ($tautanLuar as $label => $url)
              <li>
                <a href="{{ $url }}" target="_blank" rel="noopener"
                  class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white/10 px-4 text-white/85 transition hover:bg-white hover:text-main focus-visible:outline-white">
                  {{ $label }} <x-ikon name="arrow-up-right" class="size-3.5" /><span class="sr-only">(tab baru)</span>
                </a>
              </li>
            @endforeach
            {{-- Program Kotaku (dulu menu navbar; slotnya kini Laporan Keuangan): dokumen & laporan program Kota Tanpa Kumuh
                 dalam dialog. Isinya PDF dan situs luar (config/menu.php, kunci "kotaku"). --}}
            <li x-data="{ kotaku: false }">
              <button type="button" x-on:click="kotaku = true" aria-haspopup="dialog"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white/10 px-4 text-white/85 transition hover:bg-white hover:text-main focus-visible:outline-white">
                {{ config('menu.kotaku.label') }} <x-ikon name="layers" class="size-3.5" />
              </button>
              <x-dialog buka="kotaku" malas lebar="max-w-lg" judul="judul-kotaku" class="!gap-0 overflow-hidden !p-0 text-slate-900">
                <h2 id="judul-kotaku" class="border-b px-5 py-3 pr-12 text-base font-bold text-main">{{ config('menu.kotaku.label') }}</h2>
                <div class="flex max-h-[70vh] flex-col space-y-3.5 overflow-y-auto px-5 py-4 text-sm">
                  @foreach (config('menu.kotaku.menu') as $item)
                    @include('components.public.menu-kotaku-mobile', ['item' => $item])
                  @endforeach
                </div>
              </x-dialog>
            </li>
          </ul>
        </nav>

        {{-- Statistik pengunjung; dipertahankan antar-halaman saat wire:navigate (tidak memanggil Google Analytics tiap
             pindah halaman). --}}
        <div class="mt-10">
          @persist('widget-statistik')
            <livewire:widget-statistik />
          @endpersist
        </div>
      </div>
    </div>
  </div>

  <div class="border-t border-white/10">
    {{-- pl di desktop: tombol Kontak darurat & Aksesibilitas yang melayang di kiri bawah tidak menutupi baris ini. Di ponsel
         tanpa ruang tambahan di bawah (permintaan Des 2026): tombol itu menyingkir saat halaman digulir ke bawah. --}}
    <div class="container flex flex-col gap-4 py-6 lg:flex-row lg:items-end lg:justify-end lg:pl-24 xl:pl-32">
      <p class="text-xs text-white/60 lg:text-sm">
        Hak cipta &copy; {{ now()->year }} <a href="/" wire:navigate class="hover:underline focus-visible:outline-white">Diskominfo</a> Kota Kendari.
      </p>
    </div>
  </div>
</footer>
