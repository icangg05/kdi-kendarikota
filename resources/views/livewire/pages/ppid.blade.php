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
  // Kartu statistik PPID: label dan warna ikon sama dengan kartu statistik halaman PPID lama (permintaan Kabid, Des 2026),
  // supaya arti tiap kartu langsung terbaca (mis. diterima hijau, ditolak merah). Tiga per baris: dokumen, permohonan,
  // kategori informasi. Kelas warna ditulis utuh agar terbaca Tailwind.
  $statistik = [
    ['Jumlah Dokumen', 'file-text', $totalDokumen, 'bg-blue-50 text-blue-600'],
    ['Jumlah Unduhan', 'download', $totalUnduh, 'bg-indigo-50 text-indigo-600'],
    ['Jumlah Dokumen Dilihat', 'eye', $totalLihat, 'bg-purple-50 text-purple-600'],
    ['Jumlah Permohonan Informasi', 'mail', $permohonan->total, 'bg-green-50 text-green-600'],
    ['Jumlah Permohonan Diterima', 'check-circle', $permohonan->disetujui, 'bg-emerald-50 text-emerald-600'],
    ['Jumlah Permohonan Ditolak', 'x-circle', $permohonan->ditolak, 'bg-rose-50 text-rose-600'],
    ['Jumlah Informasi Berkala', 'calendar', $kategori['informasi-berkala']['jumlah'], 'bg-orange-50 text-orange-600'],
    ['Jumlah Informasi Serta Merta', 'bell', $kategori['informasi-serta-merta']['jumlah'], 'bg-red-50 text-red-600'],
    ['Jumlah Informasi Setiap Saat', 'clock', $kategori['informasi-setiap-saat']['jumlah'], 'bg-teal-50 text-teal-600'],
  ];
  // Saluran bantuan: [alamat, ikon, judul, keterangan, situs lain?]. Form kontak = seksi terakhir beranda (pesan ke /admin/pesan).
  $bantuan = [
    ['https://chatina.kendarikota.go.id', 'message-circle', 'Tanya Chatina', 'Asisten virtual Kota Kendari yang siap menjawab pertanyaan Anda.', true],
    ['/#kontak', 'mail', 'Form kontak', 'Kirim pertanyaan atau saran; tim Diskominfo membalas lewat email.', false],
    ['/ppid/profil', 'book-open', 'Profil PPID', 'Tugas, wewenang, dan maklumat pelayanan PPID Kota Kendari.', false],
  ];
@endphp

{{-- Hub Layanan Informasi Publik (PPID) dalam dunia beranda: cari dokumen publik (lintas kategori, dengan penjelasan
     kategori), tiga tugas warga di kartu navy, kartu statistik, alur & janji layanan, bantuan. --}}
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

    {{-- Statistik: grid 3×3 (dokumen, permohonan, kategori informasi). Ponsel satu kolom; tablet ikon di atas angka
         supaya tiga kolom tetap muat; desktop ikon di samping. --}}
    <section aria-labelledby="judul-statistik-ppid" class="mt-12 lg:mt-16">
      <h2 id="judul-statistik-ppid" class="text-2xl font-light tracking-tight lg:text-[2rem]">Statistik <span class="font-aksen italic text-slate-600">PPID</span></h2>
      <p class="mt-2 text-sm text-slate-600 lg:text-base">Informasi statistik dokumen dan permohonan informasi publik.</p>
      <ul class="mt-5 grid gap-3 sm:grid-cols-3 lg:gap-4">
        @foreach ($statistik as [$label, $ikon, $nilai, $warna])
          <li class="flex items-center gap-4 rounded-3xl bg-white p-5 ring-1 ring-black/5 sm:flex-col sm:items-start sm:gap-3 lg:flex-row lg:items-center lg:gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $warna }}"><x-ikon :name="$ikon" class="size-5" /></span>
            {{-- Tablet: angka didorong ke dasar kartu supaya sebaris rata walau labelnya dua baris. --}}
            <span class="flex min-w-0 flex-col sm:flex-1">
              <span class="block text-sm leading-snug text-slate-600">{{ $label }}</span>
              <span class="block pt-0.5 text-2xl font-semibold tabular-nums tracking-tight text-tinta sm:mt-auto">{{ $angka($nilai) }}</span>
            </span>
          </li>
        @endforeach
      </ul>
    </section>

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

    {{-- Bantuan: ilustrasi + judul di kiri, tiga saluran bantuan sebagai kartu krem di kanan (ponsel: bertumpuk).
         Form kontak menuju /#kontak di beranda; popup beranda tidak muncul bila alamat memuat #bagian. --}}
    <section aria-labelledby="judul-bantuan-ppid" class="mt-12 rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:mt-16 lg:p-8">
      <div class="grid gap-6 lg:grid-cols-12 lg:items-center lg:gap-8">
        <div class="flex items-center gap-5 lg:col-span-4">
          <img src="/img/help-img.webp" alt="" width="223" height="240" loading="lazy" decoding="async" class="h-24 w-auto shrink-0 lg:h-28">
          <div>
            <h2 id="judul-bantuan-ppid" class="text-xl font-semibold text-tinta lg:text-2xl">Butuh bantuan?</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Ada pertanyaan seputar layanan informasi publik? Pilih cara yang paling mudah bagi Anda.</p>
          </div>
        </div>
        <ul class="grid gap-3 sm:grid-cols-3 lg:col-span-8">
          @foreach ($bantuan as [$href, $ikon, $judul, $isi, $luar])
            <li>
              <a href="{{ $href }}" @if ($luar) target="_blank" rel="noopener" @else wire:navigate @endif
                class="group flex h-full flex-col rounded-3xl bg-krem p-4 transition hover:bg-krem-tua lg:p-5">
                <span class="flex items-center justify-between">
                  <span class="flex size-10 items-center justify-center rounded-2xl bg-white text-nthmain"><x-ikon :name="$ikon" class="size-5" /></span>
                  <x-ikon :name="$luar ? 'external-link' : 'arrow-right'" class="size-4 text-nthmain transition group-hover:translate-x-0.5" />
                </span>
                <span class="mt-3 block font-semibold text-tinta group-hover:underline">{{ $judul }}@if ($luar)<span class="sr-only"> (tab baru)</span>@endif</span>
                <span class="mt-0.5 block text-sm leading-snug text-slate-600">{{ $isi }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      </div>
    </section>
  </x-kendari-kita.kerangka>
</div>
