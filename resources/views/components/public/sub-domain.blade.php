@props(['beranda' => false])
@inject('portal', 'App\Support\PortalData')

{{-- Akses Cepat: aplikasi pilihan admin (lihat PortalData::aplikasi). Beranda 2-3 kolom, halaman dalam 4 kolom. --}}
<section aria-labelledby="judul-akses-cepat" @class(['py-8 lg:py-12' => $beranda, 'pb-16 pt-0' => ! $beranda])>
  <x-public.judul-seksi id="judul-akses-cepat" judul="Akses Cepat" keterangan="Aplikasi layanan Pemerintah Kota Kendari">
    <a href="{{ route('aplikasi') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
      Semua aplikasi <x-ikon name="arrow-right" class="size-4" />
    </a>
  </x-public.judul-seksi>

  <ul @class(['grid grid-cols-2 gap-2.5 lg:gap-4', 'lg:grid-cols-3' => $beranda, 'lg:grid-cols-4' => ! $beranda])>
    @foreach ($portal->aplikasi() as $item)
      <li><x-public.kartu-aplikasi :aplikasi="$item" /></li>
    @endforeach
  </ul>
</section>
