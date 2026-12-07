@props(['data', 'ringkas' => 5, 'buka' => ['#klasemen'], 'kunci' => 'klasemen'])

@php
  $klasemen = $data['klasemen'];
  $medali = \App\Support\Porprov::MEDALI;
  // Baris yang disembunyikan saat ringkas (urutan baris, bukan peringkat): sisa selain N teratas dan Kota Kendari.
  $posisiKendari = $klasemen->search(fn (array $b) => $b['is_kendari']);
  $sisa = max(0, $klasemen->count() - $ringkas - ($posisiKendari !== false && $posisiKendari >= $ringkas ? 1 : 0));
  $total = [
    'emas' => $klasemen->sum('emas'),
    'perak' => $klasemen->sum('perak'),
    'perunggu' => $klasemen->sum('perunggu'),
    'total' => $klasemen->sum('total'),
  ];
@endphp

{{-- Kartu klasemen kab/kota (beranda dan /porprov2026): judul, pencarian nama, tabel berlencana (components/porprov/
     tabel-klasemen), sumber & aturan peringkat, tombol tampilkan semua. Ringkas dulu (N teratas + Kota Kendari);
     terbuka penuh bila halaman dibuka lewat salah satu jangkar `buka`. --}}
<div class="overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5"
  x-data="{
    semua: @js($buka).includes(location.hash),
    cari: '',
    nama: @js($klasemen->pluck('nama')->map(fn ($n) => mb_strtolower($n))->values()),
    get kataKunci() { return this.cari.trim().toLowerCase() },
    get adaHasil() { return ! this.kataKunci || this.nama.some((n) => n.includes(this.kataKunci)) },
    // Jendela medali Kendari per cabor (tabel-klasemen): cabor yang hasil pertandingannya sedang dibuka; null = daftar cabor.
    rinci: null,
    lihatRinci(cabor) {
      this.rinci = cabor;
      this.$nextTick(() => {
        this.$refs.gulirCabor.scrollTop = 0;
        (cabor ? this.$refs.kembaliCabor : this.$refs.gulirCabor).focus({ preventScroll: true });
      });
    },
  }">
  <div class="flex flex-col gap-3 border-b border-black/5 p-5 sm:flex-row sm:items-center sm:justify-between lg:px-6">
    <div>
      <h3 class="text-lg font-semibold leading-tight text-tinta">Klasemen kab/kota</h3>
      <p class="mt-0.5 text-sm text-slate-600">Urut emas, lalu perak, lalu perunggu</p>
    </div>
    <div class="relative sm:w-64">
      <label for="cari-kontingen-{{ $kunci }}" class="sr-only">Cari kab/kota</label>
      <x-ikon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
      <input id="cari-kontingen-{{ $kunci }}" type="search" x-model="cari" placeholder="Cari kab/kota" autocomplete="off"
        class="h-11 w-full rounded-full border-0 bg-krem pl-10 pr-4 text-base text-tinta placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain sm:text-sm" />
    </div>
  </div>

  <x-porprov.tabel-klasemen :klasemen="$klasemen" :ringkas="$ringkas" :medali="$medali" :total="$total"
    :cabor-kendari="$data['caborKendari'] ?? collect()" :status="$data['statusLabel']" />

  <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-black/5 px-5 py-4 lg:px-6">
    <p class="max-w-md text-xs text-slate-600">
      Perolehan yang sama berbagi peringkat. Sumber: rekap resmi panitia Porprov XV Sultra 2026.
    </p>
    @if ($sisa > 0)
      <button type="button" x-show="! kataKunci" x-on:click="semua = ! semua" :aria-expanded="semua"
        class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-main px-4 text-sm font-semibold text-white transition hover:bg-nthmain">
        <span x-text="semua ? 'Ringkas klasemen' : 'Tampilkan semua {{ $data['jumlahKontingen'] }} daerah'">Tampilkan semua {{ $data['jumlahKontingen'] }} daerah</span>
        <x-ikon name="chevron-down" ::class="semua && 'rotate-180'" class="size-4 transition-transform" />
      </button>
    @endif
  </div>
</div>
