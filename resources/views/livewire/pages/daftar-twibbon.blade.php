@php
  $kelasTombol = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-6 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain focus-visible:ring-offset-2';
  $kelasBulat = 'flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-tinta ring-1 ring-black/10 transition hover:bg-krem hover:text-nthmain focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain';
@endphp

{{-- Twibbon (/all-twibbon) dalam dunia beranda: kisi kartu bingkai (<x-twibbon.kartu>, terbaru dulu, thumbnail ringan) dan
     SATU generator untuk semua bingkai: layar penuh di ponsel (bilah aksi di bawah, dalam jangkauan jempol), dialog dua
     kolom di desktop (kanvas | langkah, hasil, tagar, privasi). Alpine "pembuatTwibbon" + "twibbon" (resources/js/twibbon.js).
     Tautan langsung /all-twibbon?twibbon=KODE (kode samaran) membuka bingkai itu; tombol kembali ponsel menutup generator. --}}
<div>
  <x-kendari-kita.kerangka judul="Twibbon" aksen="Kota Kendari"
    keterangan="Bingkai foto resmi Pemerintah Kota Kendari untuk hari besar dan acara kota."
    href="/all-twibbon" :menu="[]" :remah="[['Twibbon', null]]" :tetangga="false" ringkas>
    <div x-data="pembuatTwibbon({ awal: @js($awal) })">
      <p class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-slate-600 lg:mb-8">
        <span><span class="font-semibold tabular-nums text-tinta">{{ $jumlah }}</span> bingkai</span>
        <span class="inline-flex items-center gap-1.5"><x-ikon name="shield" class="size-4 text-nthmain" /> Foto diolah di perangkat Anda dan tidak diunggah ke server.</span>
      </p>

      <section aria-labelledby="judul-daftar-twibbon">
        <h2 id="judul-daftar-twibbon" tabindex="-1" data-fokus-paginasi class="sr-only">Daftar bingkai twibbon</h2>
        <div wire:loading.class="opacity-60" wire:target="gotoPage, nextPage, previousPage" class="transition-opacity">
          @if ($twibbon->isNotEmpty())
            <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 lg:gap-5 xl:grid-cols-4">
              @foreach ($twibbon as $item)
                <li wire:key="twibbon-{{ $item->id }}">
                  <x-twibbon.kartu :twibbon="$item" aria-haspopup="dialog" x-on:click="buka({{ Js::from($item->dataGenerator()) }})" />
                </li>
              @endforeach
            </ul>
          @else
            <div class="rounded-[2rem] bg-white px-6 py-10 text-center ring-1 ring-black/5 lg:py-14">
              <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="image" class="size-6" /></span>
              <p class="mt-4 text-lg font-semibold">Belum ada bingkai twibbon</p>
              <p class="mx-auto mt-1 max-w-md text-slate-600">Bingkai baru tampil di sini menjelang hari besar dan acara kota.</p>
            </div>
          @endif
        </div>
        <div class="mt-10 lg:mt-12">{{ $twibbon->links('pagination.pil', ['satuan' => 'bingkai']) }}</div>
      </section>

      {{-- Generator: satu panel untuk semua bingkai. Kanvas dibuat saat panel dibuka (x-for berkunci id) dan dibuang saat ditutup. --}}
      <template x-teleport="body">
        <div x-show="terbuka" x-cloak x-kembali-tutup="terbuka" x-on:keydown.escape.window="terbuka && tutup()"
          role="dialog" aria-modal="true" aria-labelledby="judul-pembuat-twibbon"
          class="fixed inset-0 z-[99999990] flex lg:items-center lg:justify-center lg:p-6">
          <div x-show="terbuka" x-transition.opacity x-on:click="tutup()" class="absolute inset-0 hidden bg-tinta/75 backdrop-blur-sm lg:block"></div>

          <div x-show="terbuka" x-trap.noscroll.inert="terbuka"
            x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="relative flex h-[100dvh] w-full flex-col overflow-hidden bg-krem lg:h-[min(92vh,52rem)] lg:max-w-5xl lg:rounded-[2rem] lg:shadow-[0_40px_90px_-30px_rgb(0_0_0/0.6)]">
            <div class="flex shrink-0 items-center gap-3 border-b border-black/[0.06] bg-white px-4 py-3 lg:px-7 lg:py-4">
              <h2 id="judul-pembuat-twibbon" class="line-clamp-2 min-w-0 flex-1 text-base font-semibold leading-snug text-tinta lg:text-xl" x-text="aktif?.judul"></h2>
              <button type="button" x-on:click="tutup()" class="{{ $kelasBulat }}" aria-label="Tutup generator twibbon"><x-ikon name="x" class="size-5" /></button>
            </div>

            <template x-for="t in daftarAktif" :key="t.kode">
              <div x-data="twibbon(t.bingkai, t.judul, t.tagarTeks)" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain lg:grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)] lg:overflow-hidden">
                  {{-- Kolom kanvas. Kanvas mengisi lebar kolom. Desktop: dialog setinggi tetap dan kolom ini container
                       ukuran, jadi wadah selebar min(lebar kolom, tinggi kolom − 3.5rem baris tombol): kanvas persegi
                       sebesar mungkin tanpa gulir. Baris tombol selalu memakan tempat (tak terlihat sebelum ada foto),
                       jadi ukuran kanvas tidak berubah saat foto dipilih. twibbon.js menyesuaikan kanvas ke lebar wadah. --}}
                  <div class="px-4 pb-2 pt-4 lg:flex lg:flex-col lg:justify-center lg:overflow-y-auto lg:px-7 lg:py-7 lg:[container-type:size]">
                    <div x-ref="wadah" class="mx-auto w-full lg:w-[min(100cqw,100cqh_-_3.5rem)]">
                      {{-- Latar abu kanvas dipasang di pembungkus ini, BUKAN di <canvas>: fabric menyalin kelas <canvas> ke kanvas
                           interaksinya yang menumpang di atas, sehingga latar buram di sana menutupi bingkai & foto. --}}
                      <div tabindex="0" role="group" aria-label="Pratinjau twibbon. Geser foto dengan jari, mouse, atau tombol panah; ubah ukuran dengan cubit, tombol plus dan minus, atau tombol + dan − di keyboard."
                        x-on:keydown="tombolKanvas($event)"
                        class="relative aspect-square w-full touch-none overflow-hidden rounded-2xl bg-[#EEEEF3] ring-1 ring-black/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain">
                        <div wire:ignore><canvas x-ref="kanvas" width="300" height="300"></canvas></div>
                        <div x-show="memuat" class="absolute inset-0 flex items-center justify-center bg-white/60">
                          <x-ikon name="loader2" class="size-7 text-nthmain motion-safe:animate-spin" />
                          <span class="sr-only">Memuat…</span>
                        </div>
                      </div>

                      <p x-show="galat" x-text="galat" class="mt-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert"></p>

                      <div :class="namaFile ? '' : 'invisible'" class="mt-3 flex items-center justify-center gap-3">
                        <button type="button" x-on:click="ubahSkala(-0.1)" class="{{ $kelasBulat }}" aria-label="Perkecil foto"><x-ikon name="minus" class="size-4" /></button>
                        <button type="button" x-on:click="ubahSkala(0.1)" class="{{ $kelasBulat }}" aria-label="Perbesar foto"><x-ikon name="plus" class="size-4" /></button>
                        <button type="button" x-on:click="aturUlang()" class="{{ $kelasBulat }}" aria-label="Atur ulang posisi dan ukuran foto"><x-ikon name="rotate-ccw" class="size-4" /></button>
                      </div>
                    </div>
                  </div>

                  {{-- Kolom panduan, hasil, tagar --}}
                  <div class="space-y-5 px-4 pb-6 pt-3 lg:overflow-y-auto lg:border-l lg:border-black/[0.06] lg:bg-white lg:px-7 lg:py-7">
                    <ol class="grid grid-cols-3 gap-2 text-xs font-semibold sm:text-sm" aria-label="Langkah membuat twibbon">
                      @foreach (['Pilih foto', 'Atur posisi', 'Unduh & bagikan'] as $i => $langkah)
                        @php
                          $kondisiSelesai = [ 'namaFile', 'hasil', 'false' ][$i];
                          $kondisiAktif = [ '!namaFile', 'namaFile && !hasil', 'hasil' ][$i];
                        @endphp
                        <li :aria-current="({{ $kondisiAktif }}) ? 'step' : null"
                          :class="({{ $kondisiAktif }}) ? 'bg-main text-white' : (({{ $kondisiSelesai }}) ? 'bg-nthmain/10 text-main' : 'bg-white text-slate-500 ring-1 ring-inset ring-black/10')"
                          class="flex items-center gap-1.5 rounded-2xl px-2.5 py-2 leading-tight">
                          <span class="flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] tabular-nums ring-1 ring-current">
                            <span x-show="!({{ $kondisiSelesai }})">{{ $i + 1 }}</span><x-ikon name="check" class="size-3.5" x-show="{{ $kondisiSelesai }}" />
                          </span>
                          {{ $langkah }}
                        </li>
                      @endforeach
                    </ol>

                    {{-- Hasil: tanda berhasil, bagikan, dan cadangan "tekan lama" untuk peramban dalam aplikasi yang memblokir unduhan. --}}
                    <div x-show="hasil" role="status" class="rounded-[1.5rem] bg-emerald-50 p-4 ring-1 ring-emerald-200">
                      <div class="flex gap-3">
                        <img :src="hasil" alt="Hasil twibbon Anda" class="size-20 shrink-0 rounded-xl object-cover ring-1 ring-black/10" />
                        <div class="min-w-0">
                          <p class="flex items-center gap-1.5 font-semibold text-emerald-900"><x-ikon name="check-circle" class="size-4" /> Twibbon tersimpan</p>
                          <p class="mt-1 text-sm leading-snug text-emerald-900/80">Unduhan tidak berjalan (mis. di dalam aplikasi Instagram atau Facebook)? Tekan lama gambar ini lalu pilih simpan.</p>
                        </div>
                      </div>
                      <button type="button" x-show="bisaBagikan" x-on:click="bagikan()" class="{{ $kelasTombol }} mt-3 w-full bg-main text-white hover:bg-nthmain">
                        <x-ikon name="share-2" class="size-4" /> Bagikan twibbon
                      </button>
                    </div>

                    <div x-show="t.deskripsi || t.tagar.length" class="space-y-3">
                      <p x-show="t.deskripsi" x-text="t.deskripsi" class="text-sm leading-relaxed text-slate-700"></p>
                      <div x-show="t.tagar.length">
                        <ul class="flex flex-wrap gap-1.5" aria-label="Tagar">
                          <template x-for="tag in t.tagar" :key="tag">
                            <li class="rounded-full bg-krem px-2.5 py-1 text-xs font-medium text-main lg:bg-krem" x-text="tag"></li>
                          </template>
                        </ul>
                        <button type="button" x-on:click="salinTagar()" class="mt-2 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-nthmain underline-offset-4 hover:underline">
                          <x-ikon name="clipboard-check" class="size-4" /> <span aria-live="polite" x-text="tersalin ? 'Tagar disalin' : 'Salin tagar'">Salin tagar</span>
                        </button>
                      </div>
                    </div>

                    <p x-show="t.tagline" class="font-aksen text-xl italic leading-snug text-main lg:text-2xl">“<span x-text="t.tagline"></span>”</p>

                    <p class="flex items-start gap-2 text-sm leading-relaxed text-slate-600">
                      <x-ikon name="shield" class="mt-0.5 size-4 shrink-0 text-nthmain" /> Foto diolah di perangkat Anda sendiri dan tidak diunggah ke server.
                    </p>
                  </div>
                </div>

                {{-- Aksi: di ponsel bilah bawah dalam jangkauan jempol. Sebelum ada foto hanya "Pilih foto" yang utama. --}}
                <div class="shrink-0 border-t border-black/[0.06] bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:px-7 lg:py-4">
                  <div class="flex gap-2 lg:justify-end">
                    <label :class="namaFile ? 'bg-white text-main ring-1 ring-black/15 hover:bg-krem' : 'bg-main text-white hover:bg-nthmain'"
                      class="{{ $kelasTombol }} flex-1 cursor-pointer focus-within:ring-2 focus-within:ring-nthmain focus-within:ring-offset-2 lg:flex-none">
                      <x-ikon name="upload" class="size-4" /> <span x-text="namaFile ? 'Ganti foto' : 'Pilih foto'">Pilih foto</span>
                      <input class="sr-only" type="file" accept="image/png, image/jpeg" x-on:change="pilihFoto($event)" />
                    </label>
                    <button type="button" x-show="namaFile" x-on:click="unduh()" class="{{ $kelasTombol }} flex-1 bg-main text-white hover:bg-nthmain lg:flex-none">
                      <x-ikon name="download" class="size-4" /> <span x-text="hasil ? 'Unduh lagi' : 'Unduh twibbon'">Unduh twibbon</span>
                    </button>
                  </div>
                </div>
              </div>
            </template>
          </div>
        </div>
      </template>
    </div>
  </x-kendari-kita.kerangka>
</div>
