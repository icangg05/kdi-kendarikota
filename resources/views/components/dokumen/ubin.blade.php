@props(['ubin' => null, 'ikon' => 'file-text'])

{{-- Ubin di kiri baris dokumen, senada dengan ubin tanggal halaman Event: label atas (bulan / "No." / "Tahun"), angka
     besar, keterangan bawah. Tanpa data: ikon. Dekoratif; informasi lengkapnya tertulis di baris. --}}
<span aria-hidden="true" {{ $attributes->class(['flex w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-krem py-2.5 text-center sm:w-16']) }}>
  @if ($ubin)
    <span class="text-[10px] font-semibold uppercase leading-none tracking-[0.12em] text-nthmain">{{ $ubin['atas'] }}</span>
    <span @class(['mt-1.5 font-semibold tabular-nums leading-none text-tinta', 'text-2xl' => mb_strlen($ubin['angka']) <= 2, 'text-lg' => mb_strlen($ubin['angka']) > 2])>{{ $ubin['angka'] }}</span>
    @if (filled($ubin['bawah'] ?? null))
      <span class="mt-1.5 text-[11px] leading-none text-slate-600">{{ $ubin['bawah'] }}</span>
    @endif
  @else
    <x-ikon :name="$ikon" class="size-5 text-nthmain" />
  @endif
</span>
