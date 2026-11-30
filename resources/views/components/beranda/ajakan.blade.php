@props(['slider'])
@inject('portal', 'App\Support\PortalData')

@php
  // Foto latar: gambar "hero halaman" dari admin, atau slide pertama beranda. Diunduh malas (letaknya paling bawah).
  $gambar = $portal->heroPageImage()?->image ?? $slider->first()?->image;
  $telepon = $portal->setelan('no_hp_dinas');
  $email = $portal->adminEmail();
  $kontak = $telepon ? 'tel:' . preg_replace('/[^0-9+]/', '', $telepon) : ($email ? 'mailto:' . $email : null);
@endphp

{{-- Ajakan penutup beranda: keterbukaan informasi publik lewat PPID, atau kontak Diskominfo (nomor/email dari
     Pengaturan). Kartu navy membulat di dalam container, dengan jarak krem di bawahnya supaya terpisah dari footer. --}}
<section aria-labelledby="judul-ajakan" class="container pb-16 lg:pb-24">
  <div class="relative isolate overflow-hidden rounded-[2rem] bg-main text-white shadow-[0_30px_60px_-30px_rgb(23_52_84/0.6)] lg:rounded-[2.5rem]">
  <img src="{{ \App\Support\Gambar::url($gambar, 'slider') }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover opacity-40" />
  <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-br from-main/40 via-main/75 to-main"></div>
  <span aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 -z-10 size-80 rounded-full border border-white/10"></span>
  <span aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-20 -z-10 size-96 rounded-full border border-white/10"></span>

  <div class="flex flex-col items-center px-6 py-16 text-center lg:px-12 lg:py-24">
    <h2 id="judul-ajakan" class="max-w-3xl text-balance text-[2.4rem] font-light leading-[1.02] tracking-tight lg:text-[4.25rem]">
      Informasi publik, <span class="block font-aksen italic">hak setiap warga.</span>
    </h2>
    <p class="mt-5 max-w-xl text-sm leading-relaxed text-white/80 lg:text-base">
      Minta dokumen atau data resmi pemerintah kota tanpa harus datang ke kantor: isi formulir permohonan PPID secara daring.
      Ada kendala saat memakai portal ini? Tim Diskominfo siap membantu.
    </p>
    <div class="mt-8 flex flex-wrap justify-center gap-2">
      <a href="/ppid/form-permohonan" wire:navigate
        class="inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-6 text-sm font-semibold text-main transition hover:bg-krem">
        Ajukan permohonan informasi <x-ikon name="arrow-right" class="size-4" />
      </a>
      @if ($kontak)
        <a href="{{ $kontak }}"
          class="inline-flex min-h-12 items-center gap-2 rounded-full px-6 text-sm font-semibold text-white ring-1 ring-white/35 backdrop-blur transition hover:bg-white/10 focus-visible:outline-white">
          <x-ikon :name="$telepon ? 'phone' : 'mail'" class="size-4" /> Hubungi Diskominfo
        </a>
      @endif
    </div>
  </div>
  </div>
</section>
