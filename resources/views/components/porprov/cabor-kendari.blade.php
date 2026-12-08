@props(['caborKendari', 'medali', 'status' => 'Klasemen Sementara', 'jendela' => false])

@php
  $urlLambang = is_file(public_path('img/porprov/kontingen/' . \App\Support\Porprov::SLUG_KENDARI . '.webp'))
    ? asset('img/porprov/kontingen/' . \App\Support\Porprov::SLUG_KENDARI . '.webp')
    : null;
  // Ikon hasil pertandingan (sama dengan tabel jadwal /porprov2026).
  $ikonHasil = ['menang' => ['check', 'text-emerald-700'], 'kalah' => ['x', 'text-slate-500'], 'imbang' => ['minus', 'text-slate-500']];
  $tagJudul = $jendela ? 'h2' : 'h3';
  // Alpine: `rinci` = cabor yang hasil pertandingannya sedang dibuka. Di jendela klasemen hasil itu menggantikan daftar
  // cabor (null = daftar); di kartu halaman hasil dibuka sebagai jendela sendiri (x-ref hasilCabor) di atas daftar.
  $keadaan = <<<'JS'
  {
    rinci: null,
    lihatRinci(cabor) {
      this.rinci = cabor;
      this.$refs.hasilCabor?.showModal();
      this.$nextTick(() => {
        this.$refs.gulirCabor.scrollTop = 0;
        if (! this.$refs.hasilCabor) (cabor ? this.$refs.kembaliCabor : this.$refs.gulirCabor).focus({ preventScroll: true });
      });
    },
  }
  JS;
  $kelasJendela = 'dialog-anim max-h-[min(40rem,calc(100dvh-2rem))] w-[calc(100%-2rem)] max-w-lg flex-col overflow-hidden rounded-[2rem] bg-white p-0 text-tinta shadow-2xl backdrop:bg-tinta/50 open:flex';
  // Baris total menempel di bawah daftar yang bergulir. Garis atasnya bayangan dalam di tiap sel: garis tabel
  // (border-collapse) tidak ikut menempel bersama baris sticky.
  $selTotal = 'py-3 shadow-[inset_0_2px_0_rgb(0_0_0/0.1)]';
  $catatan = $caborKendari->count() . ' cabor sudah menyumbang medali; cabor lain belum. Klik cabor untuk melihat hasil pertandingannya. Sumber: rekap perolehan medali Kota Kendari.';
  $kelasTutup = 'flex size-11 shrink-0 items-center justify-center rounded-full text-slate-600 transition hover:bg-krem hover:text-tinta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
@endphp

{{-- Rincian medali Kota Kendari per cabor (permintaan Kabid Kominfo, Des 2026): daftar cabor bermedali, klik satu cabor
     menampilkan hasil pertandingannya dari Jadwal & hasil. Dua bentuk:
     - `jendela`: <dialog> yang dibuka dengan klik baris Kota Kendari di klasemen (components/porprov/tabel-klasemen
       mengirim event `buka-cabor-kendari`); hasil satu cabor menggantikan daftar di jendela yang sama, dengan tombol
       kembali "Semua cabor".
     - kartu di halaman: pengganti klasemen saat admin menyembunyikan kab/kota lain (lihat App\Support\Porprov::
       untukWeb). Daftar cabor tampil langsung, bernomor urut (kolom No, permintaan Des 2026; urutannya dari
       App\Support\Porprov::caborKendari); hasil satu cabor dibuka sebagai jendela per cabor (permintaan Des 2026).
       Di layar lebar kartu ini setinggi kartu Kota Kendari di sebelahnya (lg:absolute di dalam pembungkus lg:relative
       milik pemanggil, supaya tidak ikut menentukan tinggi baris) dan daftar cabornya bergulir di dalam; di ponsel
       setinggi isinya.
     Baris "Total Kota Kendari" selalu terlihat (permintaan Des 2026): menempel di bawah daftar yang bergulir, dan di
     kartu halaman catatan sumbernya ditaruh di luar daftar bergulir, di kaki kartu.
     Jendela memakai <dialog> bawaan: Esc, fokus, dan latar redup dari browser; klik latar juga menutup; animasi
     .dialog-anim di app.css. --}}
@if ($jendela)
  <dialog x-ref="caborKendari" aria-labelledby="judul-cabor-kendari" x-data="{{ $keadaan }}"
    x-on:buka-cabor-kendari.window="rinci = null; $el.showModal()" x-on:click="$event.target === $el && $el.close()"
    class="{{ $kelasJendela }}">
@else
  <section aria-labelledby="judul-cabor-kendari" x-data="{{ $keadaan }}"
    class="flex h-full flex-col overflow-hidden rounded-[2rem] bg-white text-tinta ring-1 ring-black/5 lg:absolute lg:inset-0">
@endif
  <div @class(['flex items-center gap-3 border-b border-black/5 py-4 pl-5 sm:pl-6', 'pr-3' => $jendela, 'pr-5 sm:pr-6' => ! $jendela])>
    @if ($urlLambang)
      <img src="{{ $urlLambang }}" alt="" width="40" height="40" class="size-10 shrink-0 object-contain">
    @endif
    <div class="min-w-0 flex-1">
      <{{ $tagJudul }} id="judul-cabor-kendari" class="text-base font-semibold leading-tight sm:text-lg">Medali Kota Kendari per cabor</{{ $tagJudul }}>
      <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">{{ $status }} Porprov XV Sultra 2026</p>
    </div>
    @if ($jendela)
      <button type="button" x-on:click="$refs.caborKendari.close()" class="{{ $kelasTutup }}">
        <x-ikon name="x" class="size-5" /><span class="sr-only">Tutup</span>
      </button>
    @endif
  </div>

  <div @if ($jendela) x-ref="gulirCabor" tabindex="-1" class="min-h-0 flex-1 overflow-y-auto overscroll-contain focus:outline-none"
    @else class="min-h-0 flex-1 [scrollbar-width:thin] lg:overflow-y-auto" @endif>
    {{-- Daftar cabor. Klik baris (nama atau angkanya) membuka hasil pertandingan cabor itu; tombol di nama cabor
         membuat baris bisa dibuka keyboard (kliknya ikut menjalankan x-on:click baris). --}}
    <div @if ($jendela) x-show="! rinci" @endif>
      <table class="w-full border-collapse text-sm tabular-nums">
        <caption class="sr-only">Perolehan medali Kota Kendari per cabang olahraga</caption>
        <thead @class(['bg-white', 'sticky top-0' => $jendela, 'lg:sticky lg:top-0' => ! $jendela])>
          <tr class="align-bottom text-[10px] font-semibold uppercase tracking-normal text-slate-500 sm:text-[11px] sm:tracking-[0.12em]">
            @unless ($jendela)
              <th scope="col" class="w-12 py-3 pl-5 text-left sm:w-14 sm:pl-6">No</th>
            @endunless
            <th scope="col" @class(['py-3 text-left', 'pl-5 sm:pl-6' => $jendela])>Cabor</th>
            @foreach ($medali as $m)
              <th scope="col" class="w-12 py-3 text-center sm:w-[4.5rem]">
                <span class="inline-flex flex-col items-center gap-1">
                  <span class="size-3 rounded-full bg-gradient-to-b {{ $m['gradien'] }} ring-1 ring-black/5" aria-hidden="true"></span>
                  {{ $m['label'] }}
                </span>
              </th>
            @endforeach
            <th scope="col" class="w-12 py-3 pr-4 text-center sm:w-[4.5rem] sm:pr-6">Total</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($caborKendari as $c)
            <tr x-on:click="lihatRinci(@js($c['cabor']))" class="cursor-pointer border-t border-black/5 transition-colors hover:bg-krem/70">
              @unless ($jendela)
                <td class="py-2.5 pl-5 font-semibold text-slate-500 sm:pl-6">{{ $loop->iteration }}</td>
              @endunless
              <th scope="row" @class(['py-2.5 pr-2 text-left font-semibold leading-snug', 'pl-5 sm:pl-6' => $jendela])>
                <button type="button" @unless ($jendela) aria-haspopup="dialog" @endunless class="inline-flex items-center gap-1 text-left font-semibold underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                  {{ $c['cabor'] }} <x-ikon name="chevron-right" class="size-3.5 shrink-0 text-nthmain" /><span class="sr-only">, lihat hasil pertandingan</span>
                </button>
              </th>
              @foreach (array_keys($medali) as $kunci)
                <td @class(['py-2.5 text-center', 'font-semibold text-tinta' => $c[$kunci] > 0, 'text-slate-400' => $c[$kunci] === 0])>{{ $c[$kunci] }}</td>
              @endforeach
              <td class="py-2.5 pr-4 text-center font-bold text-main sm:pr-6">{{ $c['total'] }}</td>
            </tr>
          @endforeach
        </tbody>
        {{-- bg-white di tfoot + bg-krem/70 di baris: latar tidak tembus pandang saat baris cabor lewat di bawahnya. --}}
        <tfoot @class(['bg-white', 'sticky bottom-0' => $jendela, 'lg:sticky lg:bottom-0' => ! $jendela])>
          <tr class="bg-krem/70">
            <th scope="row" @unless ($jendela) colspan="2" @endunless class="{{ $selTotal }} pl-5 pr-2 text-left text-[10px] font-semibold uppercase tracking-wide text-slate-600 sm:pl-6 sm:text-[11px] sm:tracking-[0.12em]">Total Kota Kendari</th>
            @foreach (array_keys($medali) as $kunci)
              <td class="{{ $selTotal }} text-center font-semibold text-tinta">{{ $caborKendari->sum($kunci) }}</td>
            @endforeach
            <td class="{{ $selTotal }} pr-4 text-center font-bold text-main sm:pr-6">{{ $caborKendari->sum('total') }}</td>
          </tr>
        </tfoot>
      </table>
      @if ($jendela)
        <p class="px-5 py-4 text-xs text-slate-600 sm:px-6">{{ $catatan }}</p>
      @endif
    </div>

    {{-- Hasil pertandingan satu cabor. Rekap medali tidak terhubung dengan Jadwal & hasil, jadi daftarnya dicari
         menurut nama cabor (App\Support\Porprov::hasilPerCabor): pertandingan yang sudah ada hasilnya, peraih medali
         dulu. Di jendela klasemen pembungkusnya memakai atribut hidden (bukan x-show, yang baru tampil lewat setTimeout)
         supaya tombol kembali sudah terlihat saat lihatRinci() memindahkan fokus ke sana. --}}
    @if ($jendela)
      <div hidden x-bind:hidden="! rinci">
        <div class="sticky top-0 z-10 border-b border-black/5 bg-white px-3 py-1.5 sm:px-4">
          <button type="button" x-ref="kembaliCabor" x-on:click="lihatRinci(null)" class="inline-flex min-h-10 items-center gap-1.5 rounded-full px-2.5 text-sm font-semibold text-nthmain transition hover:bg-krem focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
            <x-ikon name="arrow-left" class="size-4" /> Semua cabor
          </button>
        </div>
    @else
      <dialog x-ref="hasilCabor" aria-labelledby="judul-hasil-cabor" x-on:click="$event.target === $el && $el.close()" class="{{ $kelasJendela }}">
        <div class="flex items-center gap-3 border-b border-black/5 py-4 pl-5 pr-3 sm:pl-6">
          @if ($urlLambang)
            <img src="{{ $urlLambang }}" alt="" width="40" height="40" class="size-10 shrink-0 object-contain">
          @endif
          <div class="min-w-0 flex-1">
            <h2 id="judul-hasil-cabor" class="text-base font-semibold leading-tight sm:text-lg" x-text="rinci"></h2>
            <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">Hasil pertandingan Kota Kendari</p>
          </div>
          <button type="button" x-on:click="$refs.hasilCabor.close()" class="{{ $kelasTutup }}">
            <x-ikon name="x" class="size-5" /><span class="sr-only">Tutup</span>
          </button>
        </div>
        <div x-ref="gulirCabor" class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
    @endif
      @foreach ($caborKendari as $c)
        <section x-show="rinci === @js($c['cabor'])">
          <div class="px-5 pt-4 sm:px-6">
            @if ($jendela)
              <h3 class="mb-1.5 text-base font-semibold leading-tight text-tinta">{{ $c['cabor'] }}</h3>
            @endif
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm tabular-nums text-slate-700">
              @foreach ($medali as $kunci => $m)
                @if ($c[$kunci] > 0)
                  <span class="inline-flex items-center gap-1.5">
                    <span class="size-3 rounded-full bg-gradient-to-b {{ $m['gradien'] }} ring-1 ring-black/10" aria-hidden="true"></span>
                    {{ $c[$kunci] }} {{ mb_strtolower($m['label']) }}
                  </span>
                @endif
              @endforeach
            </p>
          </div>
          @if ($c['hasil']->isEmpty())
            <p class="px-5 py-5 text-sm text-slate-600 sm:px-6">Belum ada hasil pertandingan {{ $c['cabor'] }} yang tercatat di Jadwal &amp; hasil.</p>
          @else
            <p class="px-5 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-500 sm:px-6 sm:text-[11px] sm:tracking-[0.12em]">{{ $c['hasil']->count() }} hasil pertandingan</p>
            <ol class="mt-1 divide-y divide-black/[0.06]">
              @foreach ($c['hasil'] as $h)
                <li class="px-5 py-3 sm:px-6">
                  <p class="text-xs text-slate-500">{{ $h['tanggal'] }}{{ $h['waktu'] ? ' · ' . $h['waktu'] : '' }}{{ $h['nomor'] ? ' · ' . $h['nomor'] : '' }}</p>
                  <p class="mt-0.5 text-sm font-semibold leading-snug text-tinta">{{ $h['peserta'] }}@if ($h['lawan']) <span class="font-normal text-slate-600">vs {{ $h['lawan'] }}</span>@endif</p>
                  <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                    @if ($h['hasil'])
                      <span class="inline-flex items-center gap-1 font-semibold text-tinta">
                        @isset($ikonHasil[$h['kelompok']])
                          <x-ikon :name="$ikonHasil[$h['kelompok']][0]" class="size-4 shrink-0 {{ $ikonHasil[$h['kelompok']][1] }}" />
                        @endisset
                        {{ $h['hasil'] }}
                      </span>
                    @endif
                    @if ($h['medali'] && isset($medali[$h['medali']]))
                      <span class="inline-flex items-center gap-1 rounded-full bg-gradient-to-b px-2 py-0.5 text-xs font-semibold ring-1 ring-black/5 {{ $medali[$h['medali']]['gradien'] }} {{ $medali[$h['medali']]['teks'] }}">
                        <x-ikon name="medal" class="size-3.5" /> {{ $medali[$h['medali']]['label'] }}
                      </span>
                    @endif
                  </p>
                </li>
              @endforeach
            </ol>
          @endif
        </section>
      @endforeach
      <p class="border-t border-black/5 px-5 py-4 text-xs text-slate-600 sm:px-6">
        Dicari dari Jadwal &amp; hasil menurut nama cabor, hanya pertandingan yang sudah ada hasilnya. Jumlahnya bisa berbeda dari rekap medali.
      </p>
    @if ($jendela)
      </div>
    @else
        </div>
      </dialog>
    @endif
  </div>
@if ($jendela)
  </dialog>
@else
    <p class="shrink-0 px-5 py-4 text-xs text-slate-600 sm:px-6">{{ $catatan }}</p>
  </section>
@endif
