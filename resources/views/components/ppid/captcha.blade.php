@props(['gambar', 'malas' => false, 'bintang' => false])

{{-- Captcha gambar: kode dibuat, digambar, & dicek di server (App\Support\Captcha); browser hanya menerima PNG dari URL
     berversi, tidak pernah teks kodenya. Tombol "Kode baru" mengganti kode & gambar. `malas`: gambar dimuat saat mendekati
     layar (form kontak di dasar beranda), jadi kode baru dibuat hanya bagi pengunjung yang sampai ke form. --}}
@php
  $galat = $errors->first('captcha');
  $terhubung = trim('ket-captcha ' . ($galat ? 'galat-captcha' : ''));
@endphp

<div>
  <label for="captcha" class="mb-1.5 block text-sm font-semibold text-tinta">Ketik kode pada gambar{!! $bintang ? '<span class="ml-0.5 text-rose-600" aria-hidden="true">*</span>' : '' !!}</label>
  <div class="flex flex-wrap items-center gap-2">
    <img src="{{ $gambar }}" width="{{ \App\Support\Captcha::LEBAR }}" height="{{ \App\Support\Captcha::TINGGI }}" alt="Kode keamanan berupa gambar, {{ \App\Support\Captcha::PANJANG }} karakter"
      draggable="false" @if ($malas) loading="lazy" @endif class="h-14 w-48 select-none rounded-2xl bg-krem-tua ring-1 ring-black/5" />
    <button type="button" wire:click="muatUlangCaptcha" wire:loading.attr="disabled" wire:target="muatUlangCaptcha"
      class="inline-flex min-h-11 items-center gap-1.5 rounded-full px-4 text-sm font-semibold text-nthmain ring-1 ring-black/10 transition hover:bg-krem disabled:opacity-60">
      <x-ikon name="refresh-ccw" class="size-4" /> Kode baru
    </button>
  </div>
  <input id="captcha" type="text" wire:model="captcha" required autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="{{ \App\Support\Captcha::PANJANG }}"
    aria-describedby="{{ $terhubung }}" @if ($galat) aria-invalid="true" @endif
    @class(['mt-2 h-12 w-full max-w-xs rounded-full border-0 bg-white px-4 text-base uppercase tracking-[0.2em] text-tinta ring-1 transition focus:ring-2', 'ring-rose-600 focus:ring-rose-600' => $galat, 'ring-black/15 focus:ring-nthmain' => ! $galat]) />
  <p id="ket-captcha" class="mt-1.5 text-sm text-slate-600">Huruf besar atau kecil sama saja. Sulit dibaca? Tekan Kode baru.</p>
  @if ($galat)
    <p id="galat-captcha" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-rose-700"><x-ikon name="alert-circle" class="mt-0.5 size-4 shrink-0" />{{ $galat }}</p>
  @endif
</div>
