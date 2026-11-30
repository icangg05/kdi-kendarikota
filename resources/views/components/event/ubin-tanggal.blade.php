@props(['tanggal', 'bawah' => 'tahun'])

@php($t = $tanggal->copy()->locale('id'))

{{-- Ubin tanggal bersama halaman Event: bulan (atas), tanggal (besar), lalu nama hari singkat (`bawah` = "hari", untuk
     Agenda) atau tahun (`bawah` = "tahun", untuk Pengumuman). Dekoratif: tanggal lengkap ditulis untuk pembaca layar. --}}
<span aria-hidden="true" {{ $attributes->class(['flex w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-krem py-2.5 text-center sm:w-16']) }}>
  <span class="text-[10px] font-semibold uppercase leading-none tracking-[0.12em] text-nthmain">{{ $t->translatedFormat('M') }}</span>
  <span class="mt-1.5 text-2xl font-semibold tabular-nums leading-none text-tinta">{{ $t->format('j') }}</span>
  <span class="mt-1.5 text-[11px] leading-none text-slate-600">{{ $bawah === 'hari' ? $t->translatedFormat('D') : $t->format('Y') }}</span>
</span>
