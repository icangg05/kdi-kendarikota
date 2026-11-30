@php
  $urut = $this->urutAktif();
  $arah = $this->arahAktif();
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  $kelasTabel = 'w-full border-collapse text-left text-[13px] leading-snug lg:text-sm [&_td]:border-b [&_td]:border-r [&_td]:border-black/[0.08] [&_th]:border-b [&_th]:border-r [&_th]:border-black/[0.08] [&_tr>*:last-child]:border-r-0 [&_tbody_tr:last-child>td]:border-b-0';
  $kelasAksi = 'inline-flex size-8 items-center justify-center rounded-lg ring-1 ring-black/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
@endphp

{{-- Laporan Keuangan per tahun anggaran dalam dunia beranda, berbentuk tabel data seperti Daftar Informasi PPID & IPKD:
     bilah saringan (cari, tahun anggaran yang berganti di tempat, rentang tanggal disahkan), tabel bergaris dengan kolom
     yang bisa diurutkan (bawaan: menurut jenis, LKPD paling atas). Dokumen tanpa berkas menawarkan permohonan lewat PPID.
     Data dari /admin-ipkd/laporan-keuangan (App\Livewire\Pages\LaporanKeuangan). --}}
<div>
  <x-kendari-kita.kerangka judul="Laporan Keuangan" :aksen="$tahun ? 'TA ' . $tahun : null"
    keterangan="Laporan keuangan Pemerintah Kota Kendari yang telah diaudit BPK, beserta opini BPK, APBD, pertanggungjawabannya, dan laporan keuangan BUMD."
    :href="$urlTahun" :menu="[]" :remah="$tahun ? [['Laporan Keuangan', route('laporan-keuangan')], ['Tahun Anggaran ' . $tahun, null]] : [['Laporan Keuangan', null]]"
    :tetangga="false" ringkas>

    <section id="tabel-data" aria-labelledby="judul-daftar-lk" class="scroll-mt-28 rounded-2xl bg-white ring-1 ring-black/[0.08]">
      <h2 id="judul-daftar-lk" tabindex="-1" data-fokus-paginasi class="sr-only">Tabel laporan keuangan tahun anggaran {{ $tahun }}</h2>

      <x-tabel.bilah :paginator="$dokumen" id-cari="cari-lk" placeholder="Cari judul atau keterangan" label-cari="Cari dokumen"
        :keterangan="' tahun anggaran ' . $tahun . ($jenisAktif ? ', jenis ' . $jenisAktif : '') . ($kata !== '' ? ' cocok dengan “' . $kata . '”' : '') . ($ketTanggal ? ', disahkan ' . $ketTanggal : '')"
        :reset="$bisaReset" :dari="$dari" :sampai="$sampai" label-tanggal="Disahkan" slot-lebar>
        <div class="grid grid-cols-2 gap-3">
          <x-pilih-cari id="tahun-lk" label="Tahun anggaran" label-tampil padat :opsi="$daftarTahun" :nilai="$tahun" cari="Cari tahun" wire:model.live="tahun" />
          {{-- Pilihan jenis mengikuti tahun aktif: wire:key berganti supaya daftar opsinya ikut diperbarui. --}}
          <x-pilih-cari id="jenis-lk" label="Jenis" label-tampil padat :opsi="$daftarJenis" semua="Semua jenis" :nilai="$jenis" cari="Cari jenis"
            wire:model.live="jenis" wire:key="jenis-lk-{{ md5($daftarJenis->toJson()) }}" />
        </div>
      </x-tabel.bilah>

      <div wire:loading.class="opacity-60" wire:target="cari, tahun, jenis, dari, sampai, perHalaman, urutkan, hapusSaringan, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($baris->isNotEmpty())
          <table class="{{ $kelasTabel }}">
            <caption class="sr-only">Laporan keuangan tahun anggaran {{ $tahun }}, halaman {{ $dokumen->currentPage() }} dari {{ $dokumen->lastPage() }}. Kolom bertombol bisa diurutkan.</caption>
            <thead class="bg-krem/70 text-[13px]">
              <tr>
                <x-tabel.kepala label="No" class="w-12 text-center" />
                <x-tabel.kepala label="Judul dokumen" kolom="judul" :urut="$urut" :arah="$arah" />
                <x-tabel.kepala label="Jenis" kolom="jenis" :urut="$urut" :arah="$arah" class="hidden w-44 lg:table-cell" />
                <x-tabel.kepala label="Disahkan" kolom="disahkan" :urut="$urut" :arah="$arah" class="hidden w-32 md:table-cell" />
                <x-tabel.kepala label="Dilihat" kolom="dilihat" :urut="$urut" :arah="$arah" kanan class="hidden w-24 lg:table-cell" />
                <x-tabel.kepala label="Diunduh" kolom="diunduh" :urut="$urut" :arah="$arah" kanan class="hidden w-24 lg:table-cell" />
                <x-tabel.kepala label="Aksi" class="w-[5.5rem] text-center" />
              </tr>
            </thead>
            <tbody>
              @foreach ($baris as $b)
                <tr wire:key="lk-{{ $b['id'] }}" class="align-top transition-colors even:bg-krem/30 hover:bg-nthmain/[0.05]">
                  <td class="px-3 py-2 text-center tabular-nums text-slate-500">{{ $b['no'] }}</td>
                  <td class="px-3 py-2">
                    <a href="{{ $b['href'] }}" wire:navigate @class(['text-tinta underline-offset-4 hover:text-nthmain hover:underline', 'font-semibold' => $b['utama'], 'font-medium' => ! $b['utama']])>{{ $b['judul'] }}</a>
                    @if ($b['keterangan'])
                      <p class="mt-0.5 text-xs text-slate-600">{{ $b['keterangan'] }}</p>
                    @endif
                    <p class="mt-0.5 flex flex-wrap gap-x-2.5 text-xs text-slate-600 lg:hidden">
                      <span class="font-semibold text-nthmain">{{ $b['jenis'] }}</span>
                      @if ($b['disahkan']) <span class="tabular-nums md:hidden">Disahkan {{ $b['disahkan'] }}</span> @endif
                      @unless ($b['berkas']) <span>Berkas belum tersedia</span> @endunless
                    </p>
                  </td>
                  <td class="hidden px-3 py-2 lg:table-cell">
                    <span @class(['inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-main text-white' => $b['utama'], 'bg-krem text-slate-700' => ! $b['utama']])>{{ $b['jenis'] }}</span>
                  </td>
                  <td class="hidden whitespace-nowrap px-3 py-2 tabular-nums text-slate-700 md:table-cell">
                    @if ($b['disahkan']) <time datetime="{{ $b['sahIso'] }}">{{ $b['disahkan'] }}</time> @else – @endif
                  </td>
                  <td class="hidden px-3 py-2 text-right tabular-nums text-slate-700 lg:table-cell">{{ $angka($b['dilihat']) }}</td>
                  <td class="hidden px-3 py-2 text-right tabular-nums text-slate-700 lg:table-cell">{{ $angka($b['diunduh']) }}</td>
                  <td class="px-2 py-1.5">
                    <div class="flex justify-center gap-1">
                      <a href="{{ $b['href'] }}" wire:navigate title="Lihat detail" class="{{ $kelasAksi }} text-nthmain hover:bg-main hover:text-white">
                        <x-ikon name="eye" class="size-4" /><span class="sr-only">Lihat {{ $b['judul'] }}</span>
                      </a>
                      @if ($b['unduh'])
                        <a href="{{ $b['unduh'] }}" title="Unduh berkas ({{ $b['berkas'] }})" class="{{ $kelasAksi }} text-nthmain hover:bg-main hover:text-white">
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
            <p class="mt-4 text-lg font-semibold">{{ $saringAktif ? 'Tidak ada dokumen yang cocok dengan saringan' : 'Belum ada laporan keuangan' . ($tahun ? ' tahun anggaran ' . $tahun : '') }}</p>
            @if ($saringAktif)
              <button type="button" wire:click="hapusSaringan" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-main px-5 text-sm font-semibold text-white hover:bg-nthmain">Hapus saringan</button>
            @else
              <a href="/ppid/form-permohonan" wire:navigate class="mt-5 inline-flex min-h-11 items-center rounded-full bg-main px-5 text-sm font-semibold text-white hover:bg-nthmain">Ajukan permohonan informasi</a>
            @endif
          </div>
        @endif
      </div>

      @if ($dokumen->hasPages())
        <div class="border-t border-black/[0.08] px-3 py-3 sm:px-4">{{ $dokumen->links('pagination.tabel', ['satuan' => 'dokumen']) }}</div>
      @endif
    </section>

    @if ($tahun)
      <p class="mt-6 flex flex-wrap gap-x-6 gap-y-1 text-sm">
        <a href="/ppid/form-permohonan" wire:navigate class="inline-flex min-h-10 items-center gap-1 font-semibold text-nthmain hover:underline">
          Minta dokumen lain lewat PPID <x-ikon name="arrow-right" class="size-4" />
        </a>
      </p>
    @endif
  </x-kendari-kita.kerangka>
</div>
