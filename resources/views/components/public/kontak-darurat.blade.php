@php
  $kontak = \App\Support\KontakDarurat::daftar();
  $utama = $kontak[0] ?? null;
  $lainnya = array_slice($kontak, 1);
  $nomorUtama = $utama ? \App\Support\KontakDarurat::nomor($utama['nomor']) : [];
@endphp

{{-- Tombol merah melayang (kiri bawah, di atas tombol Aksesibilitas; dipasang di components/public/alat-bantu) yang
     membuka kontak darurat. Desain sendiri mengikuti tema portal: kepala navy dengan aksen serif, kontak pertama
     ditonjolkan sebagai kartu besar, sisanya ubin dua kolom di atas latar krem. Isi dari Pengaturan admin
     (App\Support\KontakDarurat), bawaan nomor nasional. Setiap nomor tautan tel: (di ponsel langsung menelepon). --}}
<div x-data="{ darurat: false }">
  <button type="button" x-on:click="darurat = true" aria-haspopup="dialog" aria-label="Kontak darurat" title="Kontak darurat"
    class="flex size-12 items-center justify-center rounded-full bg-darurat text-white shadow-[0_8px_24px_-8px_rgb(224_57_59/0.75)] ring-4 ring-darurat/15 transition hover:brightness-110">
    <x-ikon name="siren" class="size-6" />
  </button>

  {{-- text-white di wadah: tombol tutup bawaan x-dialog ikut putih di atas kepala navy; warna isi diatur per elemen. --}}
  <x-dialog buka="darurat" malas lebar="max-w-lg"
    class="max-h-[90dvh] !w-[calc(100%-1.5rem)] !gap-0 overflow-y-auto !rounded-[1.75rem] !border-0 !bg-krem !p-0 text-white">
    <div class="relative overflow-hidden bg-main px-5 pb-5 pt-6 sm:px-6">
      <span aria-hidden="true" class="pointer-events-none absolute -right-14 -top-16 size-48 rounded-full border border-white/10"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -right-4 -top-6 size-28 rounded-full border border-white/10"></span>

      <div class="relative pr-8">
        <h2 class="text-[1.75rem] font-light leading-tight tracking-tight">
          Butuh bantuan <span class="font-aksen italic text-white/80">segera?</span>
        </h2>
        <p class="mt-1 text-sm text-white/70">Nomor darurat yang bisa dihubungi dari Kota Kendari. Tekan nomor untuk langsung menelepon.</p>
      </div>

      @if ($utama)
        <div class="relative mt-5 flex items-center justify-between gap-4 rounded-2xl bg-white/10 p-4 ring-1 ring-white/15">
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-white/70">{{ $utama['nama'] }}</p>
            <p class="mt-1 flex flex-wrap items-baseline gap-x-2 text-[2.5rem] font-light leading-none tabular-nums">
              @forelse ($nomorUtama as $n)
                <a href="tel:{{ $n['tel'] }}" class="hover:underline focus-visible:outline-white" aria-label="Telepon {{ $utama['nama'] }} {{ $n['tampil'] }}">{{ $n['tampil'] }}</a>
              @empty
                {{ $utama['nomor'] }}
              @endforelse
            </p>
            @if (filled($utama['keterangan'] ?? null))
              <p class="mt-1.5 text-xs text-white/70">{{ $utama['keterangan'] }}</p>
            @endif
          </div>
          @if ($nomorUtama)
            <a href="tel:{{ $nomorUtama[0]['tel'] }}" aria-label="Telepon {{ $utama['nama'] }} {{ $nomorUtama[0]['tampil'] }}"
              class="flex size-14 shrink-0 items-center justify-center rounded-full bg-darurat text-white shadow-[0_10px_24px_-8px_rgb(224_57_59/0.8)] transition hover:brightness-110 focus-visible:outline-white">
              <x-ikon name="phone" class="size-6" />
            </a>
          @endif
        </div>
      @endif
    </div>

    @if ($lainnya)
      <ul class="grid gap-2.5 p-4 sm:grid-cols-2 sm:p-5">
        @foreach ($lainnya as $item)
          @php($nomor = \App\Support\KontakDarurat::nomor($item['nomor']))
          <li class="flex flex-col rounded-2xl bg-white p-4 ring-1 ring-black/5">
            <p class="flex items-center gap-2 text-sm font-semibold leading-tight text-tinta">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-krem text-nthmain">
                <x-ikon :name="\App\Support\KontakDarurat::ikon($item['ikon'] ?? null)" class="size-4" />
              </span>
              {{ $item['nama'] }}
            </p>
            <p class="mt-3 flex flex-wrap gap-1.5">
              @forelse ($nomor as $n)
                <a href="tel:{{ $n['tel'] }}" aria-label="Telepon {{ $item['nama'] }} {{ $n['tampil'] }}"
                  class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-krem px-3.5 text-lg font-semibold tabular-nums text-main ring-1 ring-black/5 transition hover:bg-main hover:text-white">
                  <x-ikon name="phone" class="size-3.5" /> {{ $n['tampil'] }}
                </a>
              @empty
                <span class="text-lg font-semibold text-main">{{ $item['nomor'] }}</span>
              @endforelse
            </p>
            @if (filled($item['keterangan'] ?? null))
              <p class="mt-2.5 text-xs leading-snug text-slate-500">{{ $item['keterangan'] }}</p>
            @endif
          </li>
        @endforeach
      </ul>
    @endif

    <p class="px-5 pb-5 text-xs text-slate-500 sm:px-6">Gunakan hanya dalam keadaan darurat.</p>
  </x-dialog>
</div>
