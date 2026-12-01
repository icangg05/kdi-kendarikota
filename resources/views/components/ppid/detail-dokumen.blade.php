@props([
  'judul',
  'unduh' => null,       // URL unduh (null = belum ada berkas)
  'kembali',             // [URL, label] tautan kembali ke daftar
  'info' => [],          // [label => nilai]
  'lampiran' => null,    // path di disk public untuk pratinjau
  'statistik' => [],     // [[ikon, teks], ...]
  'jumlahUnduh' => null, // total unduhan (null = tidak dihitung); naik langsung saat tombol Unduh diklik
])

{{-- Detail dokumen PPID & IPKD dalam dunia beranda: judul, angka unduhan/dilihat, rincian, aksi (unduh, pratinjau,
     kembali). Pratinjau PDF baru dimuat saat diminta (hemat data seluler; sebagian peramban ponsel tidak menampilkan
     PDF di halaman); lampiran gambar langsung tampil. Arsip ZIP/RAR hanya bisa diunduh. Bila berkas belum diunggah atau
     fisiknya tidak ada di server, tampil gambar default dokumen + tawaran permohonan, tanpa tombol unduh. --}}
@php
  // Berkas dianggap tersedia hanya bila fisiknya ada di disk (database impor bisa merujuk berkas yang tidak tersalin).
  $tersedia = $lampiran && (str_starts_with($lampiran, 'http') || \App\Support\Gambar::ada($lampiran));
  $hilang = $lampiran && ! $tersedia;
  $unduh = $tersedia ? $unduh : null;
  $ekstensi = $lampiran ? strtolower(pathinfo($lampiran, PATHINFO_EXTENSION)) : null;
  $bisaPratinjau = $tersedia && $ekstensi === 'pdf';
  $gambar = $tersedia && in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true);
  $jenis = $tersedia ? \App\Support\Tautan::jenis($lampiran) : null;
  $kelasTombol = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
@endphp

<article class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:p-10" x-data="{ pratinjau: false, diunduh: {{ (int) $jumlahUnduh }} }">
  <h2 class="text-balance text-2xl font-semibold leading-tight tracking-tight text-tinta lg:text-[2rem]">{{ $judul }}</h2>
  @if ($statistik || $jumlahUnduh !== null)
    <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-slate-600">
      @if ($jumlahUnduh !== null)
        {{-- Server menaikkan hitungan saat berkas diunduh; angka di sini ikut naik tanpa memuat ulang halaman. --}}
        <span class="inline-flex items-center gap-1.5"><x-ikon name="download" class="size-4 text-slate-500" /><span x-text="diunduh.toLocaleString('id-ID')" class="tabular-nums">{{ number_format((int) $jumlahUnduh, 0, ',', '.') }}</span>× diunduh</span>
      @endif
      @foreach ($statistik as [$ikon, $teks])
        <span class="inline-flex items-center gap-1.5"><x-ikon :name="$ikon" class="size-4 text-slate-500" />{{ $teks }}</span>
      @endforeach
    </p>
  @endif

  <dl class="mt-6 grid gap-x-6 gap-y-4 border-t border-black/[0.06] pt-6 text-sm sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($info as $label => $nilai)
      <div>
        <dt class="text-slate-600">{{ $label }}</dt>
        <dd class="mt-0.5 font-semibold text-tinta">{{ filled($nilai) ? $nilai : '–' }}</dd>
      </div>
    @endforeach
  </dl>

  <div class="mt-8 flex flex-wrap items-center gap-2">
    @if ($unduh)
      <a href="{{ $unduh }}" download @if ($jumlahUnduh !== null) x-on:click="diunduh++" @endif class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
        <x-ikon name="download" class="size-4" /> Unduh dokumen @if ($jenis && $jenis !== 'Dokumen') <span class="font-normal text-white/80">· {{ $jenis }}</span> @endif
      </a>
      @if ($bisaPratinjau)
        <button type="button" x-on:click="pratinjau = ! pratinjau" :aria-expanded="pratinjau" aria-controls="pratinjau-dokumen"
          class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem">
          <x-ikon name="eye" class="size-4" /> <span x-text="pratinjau ? 'Tutup pratinjau' : 'Pratinjau'">Pratinjau</span>
        </button>
      @endif
    @else
      <a href="/ppid/form-permohonan" wire:navigate class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain">
        <x-ikon name="file-question" class="size-4" /> Minta lewat permohonan
      </a>
    @endif
    <a href="{{ $kembali[0] }}" wire:navigate class="{{ $kelasTombol }} text-slate-700 hover:bg-krem sm:ml-auto">
      <x-ikon name="arrow-left" class="size-4" /> {{ $kembali[1] }}
    </a>
  </div>

  @if ($lampiran && in_array($ekstensi, ['zip', 'rar'], true))
    <p class="mt-4 text-sm text-slate-600">Berkas berupa arsip {{ strtoupper($ekstensi) }}; unduh lalu buka dengan aplikasi pengekstrak.</p>
  @endif

  @if (! $tersedia)
    <figure class="mt-6 overflow-hidden rounded-2xl bg-krem-tua ring-1 ring-black/5">
      <img src="{{ \App\Support\Gambar::bawaan('dokumen') }}" alt="" width="1600" height="1000" class="aspect-[16/9] w-full object-cover sm:aspect-[16/7]" />
      <figcaption class="flex items-start gap-2 border-t border-black/[0.06] bg-white px-4 py-3 text-sm leading-relaxed text-slate-700 sm:px-5">
        <x-ikon name="file-question" class="mt-0.5 size-4 shrink-0 text-nthmain" />
        <span>{{ $hilang ? 'Berkas dokumen ini belum tersedia di server, sehingga belum bisa dipratinjau atau diunduh.' : 'Berkas dokumen ini belum diunggah.' }}
          Ajukan permohonan informasi untuk mendapatkannya; petugas PPID akan menyiapkannya.</span>
      </figcaption>
    </figure>
  @endif

  @if ($gambar)
    {{-- Pratinjau memakai versi kecil WebP; berkas asli baru diunduh saat gambar diklik (tab baru). --}}
    <a href="{{ asset('storage/' . $lampiran) }}" target="_blank" rel="noopener" class="mt-6 block overflow-hidden rounded-2xl bg-krem-tua ring-1 ring-black/5">
      <img src="{{ \App\Support\Gambar::kecil($lampiran, 1280) ?? asset('storage/' . $lampiran) }}" alt="Pratinjau {{ $judul }}" loading="lazy" decoding="async" class="max-h-[75vh] w-full object-contain" />
      <span class="sr-only">(buka gambar di tab baru)</span>
    </a>
  @endif

  @if ($bisaPratinjau)
    <div id="pratinjau-dokumen" x-show="pratinjau" x-cloak class="mt-6">
      <template x-if="pratinjau">
        <iframe src="{{ asset('storage/' . $lampiran) }}" title="Pratinjau {{ $judul }}" class="h-[75vh] w-full rounded-2xl bg-krem-tua ring-1 ring-black/5"></iframe>
      </template>
      <p class="mt-2 text-sm text-slate-600">Pratinjau tidak tampil? Unduh dokumennya.</p>
    </div>
  @endif
</article>
