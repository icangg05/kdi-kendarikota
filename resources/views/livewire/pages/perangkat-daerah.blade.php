{{-- Perangkat daerah per kategori (KategoriOPD). Kartu putih per kategori disusun dua kolom bertumpuk (columns) supaya
     kategori pendek tidak menyisakan ruang kosong; daftar ditampilkan utuh tanpa kotak gulir. Tiap OPD menampilkan
     pejabat teratasnya (tautan ke halaman Pejabat yang sudah tersaring nama OPD). Tombol "Struktur" hanya muncul bila
     berkas struktur organisasi sudah diunggah; dialognya menyebut nama, jenis, dan ukuran berkas. PDF tidak ditanam di
     ponsel (Chrome Android tidak merender PDF di iframe): di sana tampil tombol Buka dan Unduh. Bila fisik berkasnya
     tidak ada di server, dialog menampilkan bagan default (img/default/struktur.svg) tanpa tombol Buka/Unduh. --}}
<div>
  <x-kendari-kita.kerangka judul="Perangkat" aksen="Daerah" :keterangan="$deskripsi" href="/kendari-kita/perangkat-daerah">
    {{-- Lompat ke kategori: daftarnya panjang (±7.600px di ponsel) dan Kecamatan, yang paling dicari warga, ada di akhir. --}}
    @if ($kategori->count() > 1)
      <nav aria-label="Lompat ke kategori" class="-mx-4 mb-6 overflow-x-auto px-4 [scrollbar-width:none] lg:mx-0 lg:mb-8 lg:px-0 [&::-webkit-scrollbar]:hidden">
        <ul class="flex gap-2 lg:flex-wrap">
          @foreach ($kategori as $grup)
            <li class="shrink-0">
              <a href="#kategori-{{ \Illuminate\Support\Str::slug($grup->nama) }}"
                class="inline-flex min-h-10 items-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-sm font-medium ring-1 ring-black/10 transition hover:ring-nthmain/40">
                {{ $grup->nama }}
                <span class="rounded-full bg-krem px-1.5 text-xs tabular-nums text-slate-600">{{ $grup->opd->count() }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
    @endif

    <div class="gap-5 lg:columns-2">
      @forelse ($kategori as $grup)
        <section id="kategori-{{ \Illuminate\Support\Str::slug($grup->nama) }}" aria-labelledby="judul-kategori-{{ \Illuminate\Support\Str::slug($grup->nama) }}"
          class="mb-4 scroll-mt-28 break-inside-avoid rounded-[1.75rem] bg-white p-5 ring-1 ring-black/5 lg:mb-5 lg:p-7">
          <div class="flex items-baseline justify-between gap-3">
            <h2 id="judul-kategori-{{ \Illuminate\Support\Str::slug($grup->nama) }}" class="text-lg font-semibold tracking-tight lg:text-xl">{{ $grup->nama }}</h2>
            @if ($grup->opd->count() > 1)
              <span class="shrink-0 text-xs tabular-nums text-slate-500">{{ $grup->opd->count() }} perangkat daerah</span>
            @endif
          </div>

          <ul class="mt-3 divide-y divide-black/[0.06]">
            @foreach ($grup->opd as $opd)
              @php
                // files bisa string (unggah tunggal) atau array (unggah banyak)
                $berkas = is_array($opd->files) ? ($opd->files[0] ?? null) : ($opd->files ?: null);
                $kepala = $pimpinan->get($opd->id);
                if ($berkas) {
                  // Fisik berkas bisa tidak ada (database impor tanpa berkas): dialog menampilkan bagan default.
                  $tersedia = \App\Support\Gambar::ada($berkas);
                  $ekstensi = strtolower(pathinfo($berkas, PATHINFO_EXTENSION));
                  $gambar = ! $tersedia || in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true);
                  $ukuran = rescue(fn () => \Illuminate\Support\Facades\Storage::disk('public')->size($berkas), null, false);
                  $ukuranTeks = $ukuran ? ($ukuran >= 1048576 ? number_format($ukuran / 1048576, 1, ',', '.') . ' MB' : max(1, round($ukuran / 1024)) . ' KB') : null;
                  $urlBerkas = asset('storage/' . $berkas);
                  $namaUnduh = 'Struktur OPD - ' . $opd->nama . ' Kota Kendari.' . $ekstensi;
                  // PDF: tinggi tetap di desktop untuk pratinjau; gambar: setinggi isinya.
                  // Ponsel: berjarak 1rem dari tepi layar dan membulat seperti kartu lain.
                  $kelasDialog = '!w-[calc(100%-2rem)] rounded-3xl px-4 py-5 sm:rounded-3xl lg:px-6 ' . ($gambar ? 'max-h-[90vh] overflow-y-auto' : 'lg:h-[90vh]');
                }
              @endphp
              <li class="flex min-h-12 items-center justify-between gap-3 py-2.5" x-data="{ buka: false }">
                <div class="min-w-0">
                  <p class="text-sm leading-snug">{{ $opd->nama }}</p>
                  @if ($kepala)
                    {{-- Tautan terlihat sebagai tautan juga di layar sentuh (warna + garis bawah samar), area tekan ≥24px. --}}
                    <a href="/profil/pejabat-pemerintah?cari={{ urlencode(trim($opd->nama)) }}" wire:navigate
                      class="mt-0.5 inline-flex min-h-6 items-center gap-1 py-0.5 text-xs font-medium leading-snug text-nthmain underline decoration-nthmain/30 underline-offset-4 transition hover:decoration-nthmain">
                      {{ $kepala->jabatan?->nama ?? 'Pimpinan' }}: {{ $kepala->nama }}
                      <x-ikon name="arrow-right" class="size-3 shrink-0" />
                    </a>
                  @endif
                </div>

                @if ($berkas)
                  <button type="button" x-on:click="buka = true"
                    class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-main/[0.07] px-3.5 text-xs font-semibold text-nthmain transition hover:bg-main/[0.13]">
                    <x-ikon name="layout-panel-top" class="size-3.5" />
                    Struktur<span class="sr-only"> organisasi {{ $opd->nama }}</span>
                  </button>

                  <x-dialog buka="buka" judul="judul-struktur-{{ $opd->id }}" lebar="max-w-5xl" class="{{ $kelasDialog }}">
                    <div class="flex min-h-0 min-w-0 flex-col">
                      <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 pr-10">
                        <div class="min-w-0">
                          <p id="judul-struktur-{{ $opd->id }}" class="font-semibold leading-tight">Struktur organisasi <span class="text-nthmain">{{ $opd->nama }}</span></p>
                          <p class="mt-0.5 truncate text-xs text-slate-500">
                            @if ($tersedia)
                              {{ strtoupper($ekstensi) }}@if ($ukuranTeks) · {{ $ukuranTeks }}@endif · {{ basename($berkas) }}
                            @else
                              Berkas belum tersedia di server
                            @endif
                          </p>
                        </div>
                        @if ($tersedia)
                        <div class="flex shrink-0 gap-2">
                          <a href="{{ $urlBerkas }}" target="_blank" rel="noopener"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 text-xs font-semibold ring-1 ring-black/10 transition hover:bg-krem">
                            <x-ikon name="external-link" class="size-4" /> Buka<span class="sr-only"> di tab baru</span>
                          </a>
                          <a href="{{ $urlBerkas }}" download="{{ $namaUnduh }}"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-main px-3.5 text-xs font-semibold text-white transition hover:bg-nthmain">
                            <x-ikon name="download" class="size-4" /> Unduh<span class="sr-only"> struktur organisasi {{ $opd->nama }}</span>
                          </a>
                        </div>
                        @endif
                      </div>

                      @if (! $tersedia)
                        <figure class="overflow-hidden rounded-2xl bg-krem-tua ring-1 ring-black/10">
                          <img src="{{ \App\Support\Gambar::bawaan('struktur') }}" alt="" width="1600" height="1000" loading="lazy" class="aspect-[16/10] max-h-[60vh] w-full object-cover" />
                          <figcaption class="flex items-start gap-2 border-t border-black/[0.06] bg-white px-4 py-3 text-sm leading-relaxed text-slate-700">
                            <x-ikon name="file-question" class="mt-0.5 size-4 shrink-0 text-nthmain" />
                            <span>Bagan struktur organisasi {{ $opd->nama }} belum tersedia di server. Silakan hubungi perangkat daerah terkait atau ajukan
                              <a href="/ppid/form-permohonan" wire:navigate class="font-semibold text-nthmain underline-offset-4 hover:underline">permohonan informasi</a>.</span>
                          </figcaption>
                        </figure>
                      @elseif ($gambar)
                        <img src="{{ $urlBerkas }}" alt="Bagan struktur organisasi {{ $opd->nama }}" class="max-h-[70vh] w-full rounded-2xl object-contain ring-1 ring-black/10" />
                      @else
                        {{-- Desktop: pratinjau PDF tertanam. Ponsel: tombol di atas saja (PDF di iframe kosong di Chrome Android). --}}
                        <div class="hidden min-h-0 flex-1 overflow-hidden rounded-2xl ring-1 ring-black/10 lg:block">
                          <template x-if="buka">
                            <iframe src="{{ $urlBerkas }}" title="Struktur organisasi {{ $opd->nama }}" class="size-full"></iframe>
                          </template>
                        </div>
                        <p class="rounded-2xl bg-krem px-4 py-3 text-sm text-slate-600 lg:hidden">Berkas PDF dibuka di penampil dokumen perangkat Anda lewat tombol <strong class="font-semibold text-tinta">Buka</strong>, atau simpan dengan <strong class="font-semibold text-tinta">Unduh</strong>.</p>
                      @endif
                    </div>
                  </x-dialog>
                @endif
              </li>
            @endforeach
          </ul>
        </section>
      @empty
        <p class="rounded-[2rem] bg-white px-6 py-10 text-center text-slate-600 ring-1 ring-black/5">Data perangkat daerah belum tersedia.</p>
      @endforelse
    </div>
  </x-kendari-kita.kerangka>
</div>
