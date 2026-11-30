@php
  // Kunci = atribut data-* di <html> (dipasang window.terapkanAksesibilitas di layout); gayanya di resources/css/app.css.
  $grup = [
    'Tampilan' => [
      ['kunci' => 'kontras', 'label' => 'Kontras tinggi', 'keterangan' => 'Pertegas beda warna teks dan latar', 'ikon' => 'contrast'],
      ['kunci' => 'abu', 'label' => 'Skala abu-abu', 'keterangan' => 'Tampilkan halaman tanpa warna', 'ikon' => 'droplet'],
      ['kunci' => 'renggang', 'label' => 'Teks renggang', 'keterangan' => 'Jarak huruf, kata, dan baris lebih lebar', 'ikon' => 'move-horizontal'],
      ['kunci' => 'sorot-tautan', 'label' => 'Sorot tautan', 'keterangan' => 'Beri garis pada semua tautan', 'ikon' => 'link'],
    ],
    'Gerak' => [
      ['kunci' => 'henti-animasi', 'label' => 'Hentikan animasi', 'keterangan' => 'Matikan slider otomatis dan teks berjalan', 'ikon' => 'pause'],
    ],
  ];
  $bacaKlik = ['kunci' => 'baca-klik', 'label' => 'Baca dengan ketukan', 'keterangan' => 'Ketuk teks untuk mendengarkannya', 'ikon' => 'mouse-pointer-click'];
@endphp

{{-- Alat bantu di kiri bawah: Kontak darurat dan Aksesibilitas (panel pengaturan tampilan & pembaca suara). Survei Kepuasan di footer.
     Pilihan aksesibilitas tersimpan di localStorage perangkat; logika di resources/js/app.js (Alpine "aksesibilitas"). --}}
<div x-data="aksesibilitas" data-alat-bantu>
  {{-- Ponsel: tombol menyingkir ke kiri saat halaman digulir ke bawah (tidak menutupi tombol aksi di isi halaman) dan
       kembali saat digulir ke atas. Tidak disembunyikan selama panel terbuka atau salah satu tombol difokus. --}}
  <div x-data="{ minggir: false, yLalu: window.scrollY }"
    x-on:scroll.window.throttle.120ms="const y = window.scrollY;
      if (window.innerWidth >= 1024 || buka || $el.contains(document.activeElement)) { minggir = false }
      else if (y > yLalu + 6 && y > 160) { minggir = true }
      else if (y < yLalu - 6) { minggir = false }
      yLalu = y"
    x-on:focusin="minggir = false"
    :class="minggir && '-translate-x-24 opacity-0 pointer-events-none'"
    class="fixed bottom-4 left-4 z-[990] flex flex-col items-start gap-2 transition duration-300 ease-out motion-reduce:transition-none lg:bottom-6 lg:left-6">
    {{-- Kontak darurat di atas tombol Aksesibilitas (posisi tombol Aksesibilitas dan panelnya tidak bergeser). --}}
    <x-public.kontak-darurat />

    <button type="button" x-on:click="buka = !buka" :aria-expanded="buka" aria-controls="panel-aksesibilitas" x-ref="pemicu"
      :aria-label="jumlahAktif ? `Aksesibilitas, ${jumlahAktif} pengaturan aktif` : 'Aksesibilitas'" title="Aksesibilitas"
      :class="buka && '!bg-main !text-white !ring-main'"
      class="relative flex size-12 items-center justify-center rounded-full bg-white text-main shadow-[0_8px_24px_-8px_rgb(23_52_84/0.55)] ring-1 ring-slate-900/10 transition hover:bg-slate-50">
      <x-ikon name="accessibility" class="size-6" />
      <span x-show="jumlahAktif" x-text="jumlahAktif" x-cloak aria-hidden="true"
        class="absolute -right-1 -top-1 flex size-5 items-center justify-center rounded-full bg-amber-400 text-[11px] font-bold text-main ring-2 ring-white"></span>
    </button>

  </div>

  {{-- Ponsel: lembar dari bawah dengan latar gelap. Desktop: kartu tumbuh ke atas dari sisi tombol Aksesibilitas
       ; klik di luar menutupnya. --}}
  <div x-show="buka" x-cloak x-transition.opacity x-on:click="buka = false" class="fixed inset-0 z-[99000] bg-slate-900/40 sm:bg-transparent"></div>

  <section id="panel-aksesibilitas" x-show="buka" x-cloak x-trap="buka" x-kembali-tutup="buka" x-on:keydown.escape="buka = false"
    role="dialog" aria-modal="true" aria-labelledby="judul-aksesibilitas"
    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-4 opacity-0"
    class="fixed inset-x-0 bottom-0 z-[99001] flex max-h-[85dvh] flex-col rounded-t-2xl bg-white text-slate-900 shadow-[0_-12px_40px_-12px_rgb(15_23_42/0.45)] sm:inset-x-auto sm:bottom-[4.5rem] sm:left-20 sm:max-h-[calc(100dvh-5.5rem)] sm:w-[23rem] sm:rounded-2xl sm:shadow-[0_2px_6px_rgb(15_23_42/0.08),0_24px_48px_-16px_rgb(23_52_84/0.5)] lg:bottom-20 lg:left-[5.5rem] lg:max-h-[calc(100dvh-6rem)]">
    <div class="flex items-start justify-between gap-3 border-b border-slate-200 py-3 pl-5 pr-2">
      <div>
        <h2 id="judul-aksesibilitas" class="text-lg font-bold leading-tight">Aksesibilitas</h2>
        <p class="mt-0.5 text-xs text-slate-600">Atur tampilan agar lebih mudah dibaca. Tersimpan di perangkat ini.</p>
      </div>
      <button type="button" x-on:click="buka = false" aria-label="Tutup aksesibilitas"
        class="flex size-10 shrink-0 items-center justify-center rounded-full text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
        <x-ikon name="x" class="size-5" />
      </button>
    </div>

    <div class="space-y-5 overflow-y-auto px-5 py-4">
      <div>
        <h3 class="text-sm font-semibold text-slate-700">Tampilan</h3>
        <div class="mt-1 divide-y divide-slate-100">
          {{-- Ukuran teks: 80–150%, langkah 10%. --}}
          <div class="flex items-center gap-3 py-2.5">
            <x-ikon name="a-large-small" class="size-5 shrink-0 text-nthmain" />
            <span id="label-ukuran-teks" class="flex-1 text-sm font-medium">Ukuran teks</span>
            <div class="flex items-center rounded-full border border-slate-200" role="group" aria-labelledby="label-ukuran-teks">
              <button type="button" x-on:click="ubahSkala(-10)" :disabled="skala <= 80" aria-label="Perkecil teks"
                class="flex size-9 items-center justify-center rounded-full text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40">
                <x-ikon name="minus" class="size-4" />
              </button>
              <output x-text="skala + '%'" aria-live="polite" class="w-12 text-center text-sm font-semibold tabular-nums">100%</output>
              <button type="button" x-on:click="ubahSkala(10)" :disabled="skala >= 150" aria-label="Perbesar teks"
                class="flex size-9 items-center justify-center rounded-full text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40">
                <x-ikon name="plus" class="size-4" />
              </button>
            </div>
          </div>

          @foreach ($grup['Tampilan'] as $o)
            <x-public.sakelar-aksesibilitas :opsi="$o" />
          @endforeach
        </div>
      </div>

      <div>
        <h3 class="text-sm font-semibold text-slate-700">Gerak</h3>
        <div class="mt-1 divide-y divide-slate-100">
          @foreach ($grup['Gerak'] as $o)
            <x-public.sakelar-aksesibilitas :opsi="$o" />
          @endforeach
        </div>
      </div>

      {{-- Pembaca suara bawaan peramban (Web Speech); disembunyikan bila peramban tidak mendukung. --}}
      <div x-show="adaSuara">
        <h3 class="text-sm font-semibold text-slate-700">Suara</h3>
        <div class="mt-1 divide-y divide-slate-100">
          <x-public.sakelar-aksesibilitas :opsi="$bacaKlik" />
        </div>
        <div class="mt-2 flex gap-2">
          <button type="button" x-on:click="bacaHalaman()"
            class="flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-nthmain text-sm font-semibold text-white transition hover:bg-main">
            <x-ikon name="volume2" class="size-4" /> Baca halaman ini
          </button>
          <button type="button" x-on:click="berhenti()" :disabled="!$store.suara.bicara" aria-label="Berhenti membaca"
            class="flex h-10 items-center justify-center gap-1.5 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">
            <x-ikon name="square" class="size-3.5 fill-current" /> Berhenti
          </button>
        </div>
        <p class="mt-2 text-xs text-slate-600">
          Saat "Baca dengan ketukan" aktif, ketukan pertama pada tautan atau tombol hanya membacanya; ketuk sekali lagi untuk membukanya.
        </p>
      </div>
    </div>

    <div class="border-t border-slate-200 px-3 py-2">
      <button type="button" x-on:click="aturUlang()" :disabled="!jumlahAktif"
        class="flex h-10 w-full items-center justify-center gap-2 rounded-lg text-sm font-semibold text-nthmain transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:text-slate-400">
        <x-ikon name="rotate-ccw" class="size-4" /> Kembalikan ke tampilan awal
      </button>
    </div>
  </section>
</div>
