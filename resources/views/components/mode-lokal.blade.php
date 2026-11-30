{{-- Penanda mode lokal/development di tepi atas setiap halaman (situs publik, halaman error, panel admin & login):
     pita amber tipis selebar layar dengan tab kecil "Mode lokal" di tengah. Muncul bila APP_ENV termasuk
     App\Support\CadanganDatabase::LINGKUNGAN_UJI; di produksi tidak dirender. Gaya sebaris supaya tetap jalan di halaman
     error (tanpa Vite) dan tidak bergantung pada CSS publik maupun admin. Tidak menangkap klik. --}}
@if (\App\Support\CadanganDatabase::bolehImpor())
  @php($label = app()->environment('local') ? 'Mode lokal' : 'Mode development')
  <style>
    .mode-lokal { position: fixed; inset: 0 0 auto; z-index: 2147483000; height: 3px; background: #d97706; pointer-events: none; }
    .mode-lokal span {
      position: absolute; top: 0; left: 50%; transform: translateX(-50%);
      padding: 0 10px 2px; border-radius: 0 0 8px 8px; background: #d97706; color: #fff;
      font: 700 10px/14px "Exo 2", ui-sans-serif, system-ui, sans-serif; letter-spacing: 0.08em; text-transform: uppercase; white-space: nowrap;
    }
  </style>
  <div class="mode-lokal" role="note" aria-label="{{ $label }}: situs berjalan dengan APP_ENV={{ app()->environment() }}, bukan server produksi.">
    <span aria-hidden="true">{{ $label }}</span>
  </div>
@endif
