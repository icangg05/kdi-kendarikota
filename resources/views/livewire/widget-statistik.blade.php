@php
  $angka ??= null;
  $format = fn (?int $n) => $n === null ? '–' : number_format($n, 0, ',', '.');
  $baris = [
    ['label' => 'Pengunjung hari ini', 'nilai' => $angka ? $format($angka['hariIni']) : '…', 'online' => false],
    ['label' => 'Total pengunjung', 'nilai' => $angka ? $format($angka['total']) : '…', 'online' => false,
      'judul' => 'Jumlah pengunjung harian sejak ' . \Illuminate\Support\Carbon::parse(\App\Support\StatistikPengunjung::MULAI)->translatedFormat('j F Y')],
    ['label' => 'Online saat ini', 'nilai' => $angka ? $format($angka['online']) : '…', 'online' => $angka && $angka['online'] !== null,
      'judul' => 'Pengunjung aktif dalam 30 menit terakhir'],
  ];
@endphp

{{-- Statistik pengunjung (Google Analytics, App\Support\StatistikPengunjung) di footer: tiga baris label–angka dengan
     garis titik-titik, angka online hijau. Lazy agar panggilan GA tidak menahan halaman; "–" bila angkanya tidak tersedia. --}}
<div class="rounded-3xl bg-white/[0.06] p-5 ring-1 ring-white/10">
  <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/55">Statistik pengunjung</p>
  <dl class="mt-2 text-sm">
    @foreach ($baris as $b)
      <div class="flex items-baseline justify-between gap-4 border-b border-dotted border-white/20 py-2.5 last:border-b-0 last:pb-0"
        @isset($b['judul']) title="{{ $b['judul'] }}" @endisset>
        <dt class="text-white/75">{{ $b['label'] }}</dt>
        <dd @class(['flex items-center gap-2 font-semibold tabular-nums', 'text-emerald-300' => $b['online'], 'text-white' => ! $b['online']])>
          @if ($b['online'])
            <span class="relative flex size-2" aria-hidden="true">
              <span class="absolute inline-flex size-full rounded-full bg-emerald-400 opacity-60 motion-safe:animate-ping"></span>
              <span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span>
            </span>
          @endif
          {{ $b['nilai'] }}
        </dd>
      </div>
    @endforeach
  </dl>
</div>
