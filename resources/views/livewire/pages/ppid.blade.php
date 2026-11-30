@use('App\Support\Ppid', 'DataPpid')

@php
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  $tugas = [
    ['/ppid/form-permohonan', 'file-text', 'Minta informasi publik', 'Isi formulir permohonan; petugas memverifikasi dalam 1×24 jam.'],
    ['/ppid/lacak-status', 'search', 'Lacak status', 'Cukup masukkan NIK; semua permohonan dan keberatan Anda tampil.'],
    ['/ppid/form-pengajuan', 'file-question', 'Ajukan keberatan', 'Bila permohonan ditolak, tidak ditanggapi, atau melewati batas waktu.'],
  ];
  $alur = [
    ['Ajukan permohonan', 'Lengkapi formulir dengan identitas (KTP) dan rincian informasi yang dibutuhkan. Simpan nomor registrasi yang tampil setelah terkirim.'],
    ['Diverifikasi petugas', 'Petugas PPID memeriksa kelengkapan permohonan dalam 1×24 jam.'],
    ['Informasi disediakan', 'Target paling lama ' . DataPpid::HARI_TARGET . ' hari. Batas menurut UU 14/2008: ' . DataPpid::HARI_KERJA_BATAS . ' hari kerja, dapat diperpanjang ' . DataPpid::HARI_KERJA_PERPANJANGAN . ' hari kerja.'],
    ['Keberatan bila perlu', 'Bila permohonan ditolak, tidak ditanggapi, atau melewati batas waktu, ajukan keberatan kepada atasan PPID.'],
  ];
@endphp

{{-- Hub Layanan Informasi Publik (PPID) dalam dunia beranda: cari dokumen publik (lintas kategori, dengan penjelasan
     kategori), tiga tugas warga di kartu navy, alur & janji layanan, laporan layanan satu kalimat, bantuan. --}}
<div>
  <x-kendari-kita.kerangka judul="Layanan Informasi" aksen="Publik" :keterangan="$keterangan" href="/ppid" :menu="DataPpid::MENU"
    :remah="[['PPID', null]]" label-nav="Halaman PPID" :tetangga="false" ringkas>

    <div class="grid gap-4 lg:grid-cols-12 lg:gap-5">
      <section aria-labelledby="judul-cari-dokumen" class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:col-span-7 lg:p-8">
        <h2 id="judul-cari-dokumen" class="text-2xl font-light tracking-tight lg:text-[2rem]">Cari dokumen <span class="font-aksen italic text-slate-600">publik</span></h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
          <span class="font-semibold tabular-nums text-tinta">{{ $angka($totalDokumen) }}</span> dokumen dari perangkat daerah Pemerintah Kota Kendari, bisa dibaca dan diunduh tanpa permohonan.
        </p>
        <form role="search" x-data="{ q: '' }" class="relative mt-5"
          x-on:submit.prevent="Livewire.navigate('/ppid/daftar-informasi' + (q.trim() ? '?cari=' + encodeURIComponent(q.trim()) : ''))">
          <label for="cari-dokumen-ppid" class="sr-only">Cari dokumen publik</label>
          <x-ikon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
          <input id="cari-dokumen-ppid" type="search" x-model="q" enterkeyhint="search" autocomplete="off" placeholder="Judul dokumen atau perangkat daerah"
            class="h-12 w-full rounded-full border-0 bg-krem pl-12 pr-28 text-base text-tinta ring-1 ring-black/5 placeholder:text-slate-500 focus:ring-2 focus:ring-nthmain" />
          <button type="submit" class="absolute right-1.5 top-1/2 inline-flex h-9 -translate-y-1/2 items-center rounded-full bg-main px-4 text-sm font-semibold text-white transition hover:bg-nthmain">Cari</button>
        </form>

        <ul class="mt-5 divide-y divide-black/[0.06]">
          @foreach ($kategori as $k)
            <li>
              <a href="/ppid/{{ $k['slug'] }}" wire:navigate class="group flex items-center gap-4 py-3.5">
                <span class="min-w-0 flex-1">
                  <span class="flex flex-wrap items-center gap-x-2 font-semibold text-tinta group-hover:underline">
                    {{ $k['label'] }} <span class="rounded-full bg-krem px-2 text-xs font-medium tabular-nums text-slate-600">{{ $angka($k['jumlah']) }}<span class="sr-only"> dokumen</span></span>
                  </span>
                  <span class="mt-0.5 block text-sm leading-snug text-slate-600">{{ $k['definisi'] }}</span>
                </span>
                <x-ikon name="arrow-right" class="size-4 shrink-0 text-nthmain transition group-hover:translate-x-0.5" />
              </a>
            </li>
          @endforeach
        </ul>
        <a href="/ppid/daftar-informasi" wire:navigate class="mt-2 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-nthmain hover:underline">
          Semua dokumen <x-ikon name="arrow-right" class="size-4" />
        </a>
      </section>

      {{-- Tugas warga: kartu navy seperti kartu tuan rumah Porprov. --}}
      <section aria-labelledby="judul-tugas-ppid" class="relative overflow-hidden rounded-[2rem] bg-main p-6 text-white lg:col-span-5 lg:p-8">
        <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-white/[0.06]"></span>
        <h2 id="judul-tugas-ppid" class="relative text-2xl font-light tracking-tight lg:text-[2rem]">Ajukan &amp; <span class="font-aksen italic text-white/75">lacak</span></h2>
        <ul class="relative mt-5 space-y-2">
          @foreach ($tugas as [$href, $ikon, $judul, $isi])
            <li>
              <a href="{{ $href }}" wire:navigate class="group flex items-center gap-4 rounded-3xl bg-white/[0.07] p-4 transition hover:bg-white/[0.12] focus-visible:outline-white">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-white text-main"><x-ikon :name="$ikon" class="size-5" /></span>
                <span class="min-w-0 flex-1">
                  <span class="block font-semibold">{{ $judul }}</span>
                  <span class="mt-0.5 block text-sm leading-snug text-white/75">{{ $isi }}</span>
                </span>
                <x-ikon name="arrow-right" class="size-4 shrink-0 transition group-hover:translate-x-0.5" />
              </a>
            </li>
          @endforeach
        </ul>
      </section>
    </div>

    <section aria-labelledby="judul-alur" class="mt-12 lg:mt-16">
      <h2 id="judul-alur" class="mb-5 text-2xl font-light tracking-tight lg:text-[2rem]">Alur <span class="font-aksen italic text-slate-600">permohonan</span></h2>
      <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:gap-4">
        @foreach ($alur as [$judul, $isi])
          <li class="rounded-3xl bg-white p-5 ring-1 ring-black/5 lg:p-6">
            <span class="flex size-9 items-center justify-center rounded-full bg-krem text-sm font-semibold tabular-nums text-main" aria-hidden="true">{{ $loop->iteration }}</span>
            <h3 class="mt-4 font-semibold text-tinta">{{ $judul }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $isi }}</p>
          </li>
        @endforeach
      </ol>
    </section>

    <div class="mt-12 grid gap-4 lg:mt-16 lg:grid-cols-12 lg:gap-5">
      <section aria-labelledby="judul-laporan-layanan" class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:col-span-8 lg:p-8">
        <h2 id="judul-laporan-layanan" class="text-xl font-semibold text-tinta">Laporan layanan</h2>
        <p class="mt-2 max-w-prose leading-relaxed text-slate-700">
          Sejauh ini <b class="font-semibold tabular-nums text-tinta">{{ $angka($permohonan->total) }}</b> permohonan informasi masuk:
          <b class="font-semibold tabular-nums text-tinta">{{ $angka($permohonan->disetujui) }}</b> disetujui,
          <b class="font-semibold tabular-nums text-tinta">{{ $angka($permohonan->ditolak) }}</b> ditolak, dan
          <b class="font-semibold tabular-nums text-tinta">{{ $angka($permohonan->diproses) }}</b> sedang diproses.
          Dokumen publik di portal ini sudah dilihat <b class="font-semibold tabular-nums text-tinta">{{ $angka($totalLihat) }}</b> kali.
        </p>
      </section>
      <section aria-labelledby="judul-bantuan-ppid" class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:col-span-4 lg:p-8">
        <h2 id="judul-bantuan-ppid" class="text-xl font-semibold text-tinta">Butuh bantuan?</h2>
        <ul class="mt-3 space-y-1 text-sm">
          <li>
            <a href="https://chatina.kendarikota.go.id" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-2 font-semibold text-nthmain hover:underline">
              <x-ikon name="mail" class="size-4" /> Tanya Chatina, asisten virtual Kota Kendari<span class="sr-only"> (tab baru)</span>
            </a>
          </li>
          <li>
            <a href="/ppid/profil" wire:navigate class="inline-flex min-h-10 items-center gap-2 font-semibold text-nthmain hover:underline">
              <x-ikon name="book-open" class="size-4" /> Profil, tugas, dan maklumat PPID
            </a>
          </li>
        </ul>
      </section>
    </div>
  </x-kendari-kita.kerangka>
</div>
