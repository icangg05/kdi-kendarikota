{{-- Logo resmi Porprov XV Sultra 2026 (maskot + tulisan). Berkasnya berlatar putih, jadi selalu ditaruh di kartu putih
     (rounded, ring tipis seperti ubin medali beranda). Lebar diatur pemanggil lewat class (mis. w-56). Dipakai di judul
     seksi Perolehan Medali beranda dan hero /porprov2026. --}}
@props(['muat' => 'lazy'])
<div {{ $attributes->class('rounded-3xl bg-white p-3 ring-1 ring-black/5 lg:p-4') }}>
  <img src="{{ asset('img/porprov/logo-porprov-xv-sultra-2026.webp') }}" alt="Logo Porprov XV Sultra 2026" width="960" height="423"
    loading="{{ $muat }}" decoding="async" class="h-auto w-full">
</div>
