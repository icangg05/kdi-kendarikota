{{-- Paginasi bawaan situs publik (Livewire, lihat WithPublicPagination): desain ringkas bersama (pagination/partials/ringkas);
     setelah pindah halaman, gulir ke puncak halaman. --}}
@if ($paginator->hasPages())
  @include('pagination.partials.ringkas', [
    'satuan' => $satuan ?? 'data',
    'gulir' => "window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' })",
  ])
@endif
