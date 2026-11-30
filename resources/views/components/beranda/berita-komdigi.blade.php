{{-- Kolom kanan tab berita: widget GPR Komdigi (skrip resmi, dimuat saat mendekati layar; lihat widgetGpr di app.js).
     Header/footer bergambar milik widget disembunyikan (gambarnya dari server pihak ketiga dan sering gagal dimuat,
     menyisakan blok ungu kosong); daftar beritanya diberi gaya kartu portal di resources/css/app.css (.widget-gpr).
     Desktop: tinggi kartu mengikuti kolom berita di kirinya (isi widget digulir di dalam), jadi tidak ada ruang kosong. --}}
<div class="flex h-full flex-col">
  <div class="mb-4">
    <h3 class="text-lg font-semibold leading-tight text-tinta">Berita Komdigi</h3>
    <p class="mt-0.5 text-sm text-slate-600">Informasi nasional dari Kementerian Komunikasi dan Digital</p>
  </div>

  <div x-data="widgetGpr" wire:ignore
    class="widget-gpr relative h-[440px] overflow-hidden rounded-3xl bg-white ring-1 ring-black/5 lg:h-auto lg:min-h-[360px] lg:flex-1">
    <div x-show="status === 'memuat'" class="absolute inset-0 z-10 flex items-center justify-center bg-white">
      <x-ikon name="loader2" class="size-7 text-nthmain motion-safe:animate-spin" />
      <span class="sr-only">Memuat berita Komdigi…</span>
    </div>

    <div x-show="status === 'gagal'" x-cloak class="absolute inset-0 z-10 flex items-center justify-center bg-main px-6">
      <div class="text-center text-white">
        <p class="font-semibold">Berita Komdigi belum bisa dimuat</p>
        <p class="mb-5 mt-2 text-sm text-white/70">Layanan Komdigi sedang tidak dapat dihubungi.</p>
        <button type="button" x-on:click="muat()"
          class="inline-flex min-h-10 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-main transition hover:bg-krem">
          <x-ikon name="refresh-ccw" class="size-4" /> Muat ulang
        </button>
      </div>
    </div>

    <div class="absolute inset-0">
      <div id="gpr-kominfo-widget-container"></div>
    </div>
  </div>

  <a href="https://komdigi.go.id/berita/artikel-gpr" target="_blank" rel="noopener"
    class="mt-4 inline-flex min-h-10 items-center gap-1.5 self-start text-sm font-semibold text-nthmain hover:underline">
    Semua berita di komdigi.go.id <x-ikon name="external-link" class="size-3.5" />
  </a>
</div>
