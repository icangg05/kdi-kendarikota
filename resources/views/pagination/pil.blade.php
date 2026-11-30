{{-- Paginasi halaman berkerangka beranda (agenda, pengumuman, arsip, direktori, pejabat, …): desain ringkas bersama
     (pagination/partials/ringkas). Setelah pindah halaman, gulir ke pil navigasi halaman (tepat di atas daftar), lalu
     fokus ke [data-fokus-paginasi] (judul daftar) supaya pengguna keyboard & pembaca layar tidak kembali ke awal halaman.
     Data opsional: ['satuan' => 'agenda']. --}}
@if ($paginator->hasPages())
  @include('pagination.partials.ringkas', [
    'satuan' => $satuan ?? 'data',
    'gulir' => "(document.getElementById('navigasi-kendari-kita') ?? document.body).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' }); setTimeout(() => document.querySelector('[data-fokus-paginasi]')?.focus({ preventScroll: true }), 500)",
  ])
@endif
