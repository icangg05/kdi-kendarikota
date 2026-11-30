@use('App\Support\Ppid', 'DataPpid')

@php
  $urut = $this->urutAktif();
  $arah = $this->arahAktif();
  $kelasTabel = 'w-full border-collapse text-left text-[13px] leading-snug lg:text-sm [&_td]:border-b [&_td]:border-r [&_td]:border-black/[0.08] [&_th]:border-b [&_th]:border-r [&_th]:border-black/[0.08] [&_tr>*:last-child]:border-r-0 [&_tbody_tr:last-child>td]:border-b-0';
  $kelasAksi = 'inline-flex size-8 items-center justify-center rounded-lg ring-1 ring-black/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
@endphp

{{-- Dokumen pelaporan IPKD dalam dunia beranda: kartu tabel data padat dengan bilah saringan (cari, tahun pelaporan
     bersaringan yang berganti di tempat, rentang tanggal terbit), ringkasan & baris per halaman, tabel bergaris dengan kolom
     yang bisa diurutkan. Dokumen tanpa berkas fisik menawarkan permohonan lewat PPID. --}}
<div>
  <x-kendari-kita.kerangka judul="Dokumen" :aksen="'IPKD ' . $tahun"
    keterangan="Dokumen pelaporan IPKD Pemerintah Kota Kendari per tahun pelaporan: APBD dan perubahannya, laporan keuangan, opini BPK, RKPD, serta dokumen perencanaan anggaran."
    href="/ppid/ipkd" :menu="DataPpid::MENU" :remah="DataPpid::remah(['IPKD', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>

    <section id="tabel-data" aria-labelledby="judul-daftar-ipkd" class="scroll-mt-28 rounded-2xl bg-white ring-1 ring-black/[0.08]">
      <h2 id="judul-daftar-ipkd" tabindex="-1" data-fokus-paginasi class="sr-only">Tabel dokumen IPKD {{ $tahun }}</h2>

      <x-tabel.bilah :paginator="$dokumen" id-cari="cari-ipkd" placeholder="Cari judul dokumen" label-cari="Cari dokumen"
        :keterangan="' tahun ' . $tahun . ($kata !== '' ? ' cocok dengan “' . $kata . '”' : '') . ($ketTanggal ? ', terbit ' . $ketTanggal : '')"
        :reset="$bisaReset" :dari="$dari" :sampai="$sampai">
        <x-pilih-cari id="tahun-ipkd" label="Tahun pelaporan" label-tampil padat :opsi="$daftarTahun" :nilai="$tahun" cari="Cari tahun" wire:model.live="tahun" />
      </x-tabel.bilah>

      <div wire:loading.class="opacity-60" wire:target="cari, tahun, dari, sampai, perHalaman, urutkan, hapusSaringan, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($baris->isNotEmpty())
          <table class="{{ $kelasTabel }}">
            <caption class="sr-only">Dokumen pelaporan IPKD tahun {{ $tahun }}, halaman {{ $dokumen->currentPage() }} dari {{ $dokumen->lastPage() }}. Kolom bertombol bisa diurutkan.</caption>
            <thead class="bg-krem/70 text-[13px]">
              <tr>
                <x-tabel.kepala label="No" class="w-12 text-center" />
                <x-tabel.kepala label="Judul dokumen" kolom="judul" :urut="$urut" :arah="$arah" />
                <x-tabel.kepala label="Disahkan" kolom="disahkan" :urut="$urut" :arah="$arah" class="hidden w-32 md:table-cell" />
                <x-tabel.kepala label="Diterbitkan" kolom="terbit" :urut="$urut" :arah="$arah" class="hidden w-32 lg:table-cell" />
                <x-tabel.kepala label="Berkas" class="hidden w-32 sm:table-cell" />
                <x-tabel.kepala label="Aksi" class="w-[5.5rem] text-center" />
              </tr>
            </thead>
            <tbody>
              @foreach ($baris as $b)
                <tr wire:key="ipkd-{{ $b['id'] }}" class="align-top transition-colors even:bg-krem/30 hover:bg-nthmain/[0.05]">
                  <td class="px-3 py-2 text-center tabular-nums text-slate-500">{{ $b['no'] }}</td>
                  <td class="px-3 py-2">
                    <a href="{{ $b['href'] }}" wire:navigate class="font-medium text-tinta underline-offset-4 hover:text-nthmain hover:underline">{{ $b['judul'] }}</a>
                    <p class="mt-0.5 flex flex-wrap gap-x-2.5 text-xs text-slate-600 md:hidden">
                      @if ($b['disahkan']) <span class="tabular-nums">Disahkan {{ $b['disahkan'] }}</span> @endif
                      <span class="sm:hidden">{{ $b['berkas'] ?? 'Berkas belum tersedia' }}</span>
                    </p>
                  </td>
                  <td class="hidden whitespace-nowrap px-3 py-2 tabular-nums text-slate-700 md:table-cell">
                    @if ($b['disahkan']) <time datetime="{{ $b['sahIso'] }}">{{ $b['disahkan'] }}</time> @else – @endif
                  </td>
                  <td class="hidden whitespace-nowrap px-3 py-2 tabular-nums text-slate-700 lg:table-cell">
                    @if ($b['terbit']) <time datetime="{{ $b['terbitIso'] }}">{{ $b['terbit'] }}</time> @else – @endif
                  </td>
                  <td class="hidden whitespace-nowrap px-3 py-2 sm:table-cell">
                    @if ($b['berkas'])
                      <span class="inline-flex items-center gap-1.5 text-slate-700"><x-ikon name="file-text" class="size-3.5 shrink-0 text-nthmain" />{{ $b['berkas'] }}</span>
                    @else
                      <span class="text-slate-500">Belum tersedia</span>
                    @endif
                  </td>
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
                        <a href="/ppid/form-permohonan" wire:navigate title="Minta lewat permohonan informasi" class="{{ $kelasAksi }} text-slate-600 hover:bg-krem">
                          <x-ikon name="file-question" class="size-4" /><span class="sr-only">Minta {{ $b['judul'] }} lewat permohonan informasi</span>
                        </a>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @else
          <div class="px-6 py-10 text-center lg:py-14">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="inbox" class="size-6" /></span>
            <p class="mt-4 text-lg font-semibold">{{ $saringAktif ? 'Tidak ada dokumen yang cocok dengan saringan' : 'Belum ada dokumen pelaporan tahun ' . $tahun }}</p>
            @if ($saringAktif)
              <button type="button" wire:click="hapusSaringan" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-main px-5 text-sm font-semibold text-white hover:bg-nthmain">Hapus saringan</button>
            @endif
          </div>
        @endif
      </div>

      @if ($dokumen->hasPages())
        <div class="border-t border-black/[0.08] px-3 py-3 sm:px-4">{{ $dokumen->links('pagination.tabel', ['satuan' => 'dokumen']) }}</div>
      @endif
    </section>
  </x-kendari-kita.kerangka>
</div>
