@use('App\Support\Ppid', 'DataPpid')

@php
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  // Pindah kategori mempertahankan saringan yang sedang dipakai.
  $kueri = http_build_query(array_filter(['cari' => $kata, 'dari' => $dari, 'sampai' => $sampai, 'per' => $perHalaman !== '25' ? $perHalaman : null]));
  $kueri = $kueri !== '' ? '?' . $kueri : '';
  $kelasChip = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $chipAktif = 'bg-nthmain/10 text-main ring-1 ring-inset ring-nthmain/50';
  $chipPasif = 'text-slate-700 ring-1 ring-inset ring-black/10 hover:bg-white';
  $kelasTombol = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $urut = $this->urutAktif();
  $arah = $this->arahAktif();
  // Tabel bergaris padat: garis di setiap sel, tanpa garis ganda di tepi kartu.
  $kelasTabel = 'w-full border-collapse text-left text-[13px] leading-snug lg:text-sm [&_td]:border-b [&_td]:border-r [&_td]:border-black/[0.08] [&_th]:border-b [&_th]:border-r [&_th]:border-black/[0.08] [&_tr>*:last-child]:border-r-0 [&_tbody_tr:last-child>td]:border-b-0';
  $kelasAksi = 'inline-flex size-8 items-center justify-center rounded-lg ring-1 ring-black/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
  $remah = $kategori
    ? DataPpid::remah(['Daftar Informasi', '/ppid/daftar-informasi'], [DataPpid::KATEGORI[$kategori]['label'], null])
    : DataPpid::remah(['Daftar Informasi', null]);
@endphp

{{-- Daftar Informasi Publik PPID dalam dunia beranda: chip kategori (URL /ppid/{kategori}) lalu kartu tabel data padat:
     bilah saringan (cari, perangkat daerah bersaringan, rentang tanggal terbit), ringkasan & baris per halaman, tabel
     bergaris dengan kolom yang bisa diurutkan (kolom menyusut di layar kecil; isinya pindah ke bawah judul), paginasi. --}}
<div>
  <x-kendari-kita.kerangka :judul="$kategori ? 'Informasi' : 'Daftar Informasi'" :aksen="$kategori ? DataPpid::KATEGORI[$kategori]['aksen'] : 'Publik'"
    :keterangan="$kategori ? DataPpid::KATEGORI[$kategori]['definisi'] : 'Dokumen informasi publik dari perangkat daerah Pemerintah Kota Kendari, bisa dibaca dan diunduh tanpa permohonan.'"
    href="/ppid/daftar-informasi" :arus="$kategori ? 'true' : 'page'" :menu="DataPpid::MENU" :remah="$remah" label-nav="Halaman PPID" :tetangga="false" ringkas>

    <nav aria-label="Kategori informasi" x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
      class="relative mb-4 flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
      <a href="/ppid/daftar-informasi{{ $kueri }}" wire:navigate.preserve-scroll @if (! $kategori) aria-current="page" @endif
        @class([$kelasChip, $chipAktif => ! $kategori, $chipPasif => $kategori])>
        @if (! $kategori) <x-ikon name="check" class="size-4" /> @endif
        Semua <span class="text-xs tabular-nums text-slate-600">{{ $angka($jumlahKategori->sum()) }}<span class="sr-only"> dokumen</span></span>
      </a>
      @foreach (DataPpid::KATEGORI as $slug => $k)
        <a href="/ppid/{{ $slug }}{{ $kueri }}" wire:navigate.preserve-scroll @if ($kategori === $slug) aria-current="page" @endif
          @class([$kelasChip, $chipAktif => $kategori === $slug, $chipPasif => $kategori !== $slug])>
          @if ($kategori === $slug) <x-ikon name="check" class="size-4" /> @endif
          {{ $k['label'] }} <span class="text-xs tabular-nums text-slate-600">{{ $angka($jumlahKategori[$slug] ?? 0) }}<span class="sr-only"> dokumen</span></span>
        </a>
      @endforeach
    </nav>

    <section id="tabel-data" aria-labelledby="judul-daftar-informasi" class="scroll-mt-28 rounded-2xl bg-white ring-1 ring-black/[0.08]">
      <h2 id="judul-daftar-informasi" tabindex="-1" data-fokus-paginasi class="sr-only">Tabel {{ $kategori ? DataPpid::KATEGORI[$kategori]['label'] : 'daftar informasi publik' }}</h2>

      <x-tabel.bilah :paginator="$dokumen" id-cari="cari-informasi" placeholder="Judul dokumen atau perangkat daerah" label-cari="Cari dokumen"
        :keterangan="($opdAktif ? ' dari ' . $opdAktif['label'] : '') . ($kata !== '' ? ' cocok dengan “' . $kata . '”' : '') . ($ketTanggal ? ', terbit ' . $ketTanggal : '')"
        :reset="$bisaReset" :dari="$dari" :sampai="$sampai">
        @if ($daftarOpd->count() > 1)
          <x-pilih-cari id="opd-informasi" label="Perangkat daerah" label-tampil padat :opsi="$daftarOpd" semua="Semua perangkat daerah" :nilai="$opd" cari="Cari perangkat daerah"
            wire:model.live="opd" wire:key="opd-{{ md5($daftarOpd->toJson()) }}" />
        @endif
      </x-tabel.bilah>

      <div wire:loading.class="opacity-60" wire:target="cari, opd, dari, sampai, perHalaman, urutkan, hapusSaringan, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($baris->isNotEmpty())
          <table class="{{ $kelasTabel }}">
            <caption class="sr-only">{{ $kategori ? DataPpid::KATEGORI[$kategori]['label'] : 'Daftar informasi publik' }}, halaman {{ $dokumen->currentPage() }} dari {{ $dokumen->lastPage() }}. Kolom bertombol bisa diurutkan.</caption>
            <thead class="bg-krem/70 text-[13px]">
              <tr>
                <x-tabel.kepala label="No" class="w-12 text-center" />
                <x-tabel.kepala label="Judul informasi" kolom="judul" :urut="$urut" :arah="$arah" />
                <x-tabel.kepala label="Perangkat daerah" class="hidden w-48 lg:table-cell" />
                @unless ($kategori)
                  <x-tabel.kepala label="Kategori" class="hidden w-36 xl:table-cell" />
                @endunless
                <x-tabel.kepala label="Tanggal terbit" kolom="tanggal" :urut="$urut" :arah="$arah" class="hidden w-32 md:table-cell" />
                <x-tabel.kepala label="Dilihat" kolom="dilihat" :urut="$urut" :arah="$arah" kanan class="hidden w-24 lg:table-cell" />
                <x-tabel.kepala label="Diunduh" kolom="diunduh" :urut="$urut" :arah="$arah" kanan class="hidden w-24 lg:table-cell" />
                <x-tabel.kepala label="Aksi" class="w-[5.5rem] text-center" />
              </tr>
            </thead>
            <tbody>
              @foreach ($baris as $b)
                <tr wire:key="dok-{{ $b['id'] }}" class="align-top transition-colors even:bg-krem/30 hover:bg-nthmain/[0.05]">
                  <td class="px-3 py-2 text-center tabular-nums text-slate-500">{{ $angka($b['no']) }}</td>
                  <td class="px-3 py-2">
                    <a href="{{ $b['href'] }}" wire:navigate class="font-medium text-tinta underline-offset-4 hover:text-nthmain hover:underline">{{ $b['judul'] }}</a>
                    <p class="mt-0.5 flex flex-wrap gap-x-2.5 text-xs text-slate-600 lg:hidden">
                      <span>{{ $b['opd'] }}</span>
                      @if ($b['tanggal']) <span class="tabular-nums md:hidden">{{ $b['tanggal'] }}</span> @endif
                      @unless ($kategori) <span>{{ $b['kategori'] }}</span> @endunless
                    </p>
                  </td>
                  <td class="hidden px-3 py-2 text-slate-700 lg:table-cell">{{ $b['opd'] }}</td>
                  @unless ($kategori)
                    <td class="hidden whitespace-nowrap px-3 py-2 text-slate-700 xl:table-cell">{{ $b['kategori'] }}</td>
                  @endunless
                  <td class="hidden whitespace-nowrap px-3 py-2 tabular-nums text-slate-700 md:table-cell">
                    @if ($b['tanggal']) <time datetime="{{ $b['iso'] }}">{{ $b['tanggal'] }}</time> @else – @endif
                  </td>
                  <td class="hidden px-3 py-2 text-right tabular-nums text-slate-700 lg:table-cell">{{ $b['dilihat'] }}</td>
                  <td class="hidden px-3 py-2 text-right tabular-nums text-slate-700 lg:table-cell">{{ $b['diunduh'] }}</td>
                  <td class="px-2 py-1.5">
                    <div class="flex justify-center gap-1">
                      <a href="{{ $b['href'] }}" wire:navigate title="Lihat detail" class="{{ $kelasAksi }} text-nthmain hover:bg-main hover:text-white">
                        <x-ikon name="eye" class="size-4" /><span class="sr-only">Lihat {{ $b['judul'] }}</span>
                      </a>
                      @if ($b['unduh'])
                        <a href="{{ $b['unduh'] }}" title="Unduh berkas" class="{{ $kelasAksi }} text-nthmain hover:bg-main hover:text-white">
                          <x-ikon name="download" class="size-4" /><span class="sr-only">Unduh {{ $b['judul'] }}</span>
                        </a>
                      @else
                        <span title="Berkas belum tersedia" class="{{ $kelasAksi }} cursor-not-allowed text-slate-300 ring-black/5">
                          <x-ikon name="download" class="size-4" /><span class="sr-only">Berkas {{ $b['judul'] }} belum tersedia</span>
                        </span>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @else
          <div class="px-6 py-10 text-center lg:py-14">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon :name="$saringAktif ? 'search' : 'inbox'" class="size-6" /></span>
            <p class="mt-4 text-balance text-lg font-semibold">{{ $saringAktif ? 'Tidak ada dokumen yang cocok dengan saringan' : 'Belum ada dokumen di kategori ini' }}</p>
            <p class="mx-auto mt-1 max-w-md text-slate-600">Dokumen yang Anda perlukan belum tersedia? Ajukan permohonan informasi; petugas PPID akan menyiapkannya.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
              @if ($saringAktif)
                <button type="button" wire:click="hapusSaringan" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">Hapus saringan</button>
              @endif
              <a href="/ppid/form-permohonan" wire:navigate class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem">Ajukan permohonan</a>
            </div>
          </div>
        @endif
      </div>

      @if ($dokumen->hasPages())
        <div class="border-t border-black/[0.08] px-3 py-3 sm:px-4">{{ $dokumen->links('pagination.tabel', ['satuan' => 'dokumen']) }}</div>
      @endif
    </section>
  </x-kendari-kita.kerangka>
</div>
