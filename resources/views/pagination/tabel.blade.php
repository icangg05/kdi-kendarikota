{{-- Paginasi tabel data (Daftar Informasi PPID, IPKD): desain ringkas bersama (pagination/partials/ringkas). Setelah pindah
     halaman, gulir ke puncak tabel (#tabel-data) dan fokus ke judulnya, bukan ke puncak halaman. --}}
@if ($paginator->hasPages())
  @include('pagination.partials.ringkas', [
    'satuan' => $satuan ?? 'data',
    'gulir' => "(document.getElementById('tabel-data') ?? document.body).scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' }); setTimeout(() => document.querySelector('[data-fokus-paginasi]')?.focus({ preventScroll: true }), 400)",
  ])
@endif
