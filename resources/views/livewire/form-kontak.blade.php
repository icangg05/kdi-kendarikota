@inject('portal', 'App\Support\PortalData')
@php
  $alamat = preg_replace('/^\s*Alamat\s*:\s*/i', '', (string) $portal->setelan('alamat', ''));
  $email = $portal->adminEmail();
  $telepon = $portal->setelan('no_hp_dinas');
  $telepon = $telepon && preg_match('/\d/', $telepon) ? $telepon : null;
  // Subjek: pilihan bersaringan dari PesanKontak::SUBJEK, terakhir "Lainnya" untuk ditulis sendiri.
  $opsiSubjek = collect(\App\Models\PesanKontak::SUBJEK)->map(fn ($label, $kunci) => ['nilai' => $kunci, 'label' => $label])->values()
    ->push(['nilai' => \App\Models\PesanKontak::LAINNYA, 'label' => 'Lainnya (tulis sendiri)'])->all();
  $galatSubjek = $errors->first('subjek');
@endphp

{{-- Form kontak (seksi terakhir beranda, sebelum footer): info kontak resmi di kiri, form di kanan dalam kartu putih membulat.
     Isian & captcha memakai komponen form PPID (x-ppid.isian, x-ppid.captcha; gambar captcha dimuat malas). Subjek dipilih
     lewat pilihan bersaringan (x-pilih-cari); "Lainnya" memunculkan isian untuk menulis subjek sendiri. Pesan masuk ke
     /admin/pesan. Isian "situs" adalah jebakan bot: disembunyikan dari layar & pembaca layar. --}}
<section id="kontak" aria-labelledby="judul-kontak" class="scroll-mt-24 pb-16 lg:pb-24">
  <div class="container">
    <div class="grid grid-cols-1 gap-10 rounded-[2rem] bg-white p-6 ring-1 ring-black/5 sm:p-8 lg:grid-cols-12 lg:gap-14 lg:rounded-[2.5rem] lg:p-12">
      <div class="lg:col-span-5">
        <h2 id="judul-kontak" class="text-balance text-[2rem] font-light leading-[1.05] tracking-tight text-tinta lg:text-[3.25rem]">
          Hubungi <span class="font-aksen italic text-slate-500">kami</span>
        </h2>
        <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-600 lg:text-base">
          Punya pertanyaan, saran, atau kendala seputar layanan Pemerintah Kota Kendari dan portal ini? Tulis pesan Anda; tim Diskominfo membalas lewat email.
        </p>

        <dl class="mt-8 space-y-4 text-sm">
          @if ($alamat !== '')
            <div class="flex gap-3">
              <dt class="sr-only">Alamat</dt>
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="map-pin" class="size-5" /></span>
              <dd class="pt-0.5 leading-relaxed text-slate-700">{{ $alamat }}</dd>
            </div>
          @endif
          @if ($email)
            <div class="flex items-center gap-3">
              <dt class="sr-only">Email</dt>
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="mail" class="size-5" /></span>
              <dd><a href="mailto:{{ $email }}" class="break-all font-medium text-nthmain hover:underline">{{ $email }}</a></dd>
            </div>
          @endif
          @if ($telepon)
            <div class="flex items-center gap-3">
              <dt class="sr-only">Telepon</dt>
              <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="phone" class="size-5" /></span>
              <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $telepon) }}" class="font-medium text-nthmain hover:underline">{{ $telepon }}</a></dd>
            </div>
          @endif
        </dl>

        <p class="mt-8 max-w-md rounded-2xl bg-krem px-4 py-3 text-xs leading-relaxed text-slate-600">
          Data Anda hanya dipakai untuk membalas pesan ini. Untuk permohonan informasi publik resmi, gunakan
          <a href="/ppid/form-permohonan" wire:navigate class="font-semibold text-nthmain hover:underline">formulir PPID</a>.
        </p>
      </div>

      <div class="lg:col-span-7">
        @if ($terkirim)
          <div role="status" class="flex h-full flex-col items-start justify-center rounded-[1.75rem] bg-main p-6 text-white sm:p-8">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-white/10"><x-ikon name="check-circle" class="size-6 text-emerald-300" /></span>
            <p class="mt-5 text-2xl font-light leading-tight">Pesan Anda <span class="font-aksen italic text-white/80">sudah kami terima.</span></p>
            <p class="mt-2 max-w-md text-sm leading-relaxed text-white/75">Terima kasih. Tim Diskominfo Kota Kendari akan membalas ke email yang Anda tuliskan.</p>
            <button type="button" wire:click="kirimLagi"
              class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-main transition hover:bg-krem focus-visible:outline-white">
              <x-ikon name="mail" class="size-4" /> Kirim pesan lain
            </button>
          </div>
        @else
          <form wire:submit="kirim" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <p class="text-sm text-slate-600 sm:col-span-2">Isian bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.</p>
            <x-ppid.isian nama="nama" label="Nama lengkap" wajib bintang autocomplete="name" maxlength="100" />
            <x-ppid.isian nama="email" label="Email" wajib bintang type="email" autocomplete="email" inputmode="email" maxlength="150" />
            <x-ppid.isian nama="telepon" label="Nomor telepon/WhatsApp" type="tel" autocomplete="tel" inputmode="tel" maxlength="30" />
            <div>
              <label for="subjek" class="mb-1.5 block text-sm font-semibold text-tinta">Subjek<span class="ml-0.5 text-rose-600" aria-hidden="true">*</span></label>
              <x-pilih-cari id="subjek" label="Subjek" :opsi="$opsiSubjek" :nilai="$subjek" kosong="Pilih subjek…" cari="Cari subjek…"
                :galat="(bool) $galatSubjek" :terhubung="$galatSubjek ? 'galat-subjek' : null" wire:model.live="subjek" />
              @if ($galatSubjek)
                <p id="galat-subjek" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-rose-700"><x-ikon name="alert-circle" class="mt-0.5 size-4 shrink-0" />{{ $galatSubjek }}</p>
              @endif
              @if ($subjek === \App\Models\PesanKontak::LAINNYA)
                <div class="mt-3">
                  <x-ppid.isian nama="subjekLain" label="Tulis subjek Anda" wajib bintang maxlength="150" placeholder="mis. Informasi beasiswa daerah"
                    x-init="$nextTick(() => $el.focus())" />
                </div>
              @endif
            </div>
            <div class="sm:col-span-2">
              <x-ppid.isian nama="pesan" label="Pesan" wajib bintang jenis="textarea" rows="5" maxlength="3000" />
            </div>

            {{-- Jebakan bot: tidak terlihat dan tidak terjangkau keyboard/pembaca layar. --}}
            <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
              <label for="situs">Situs web (jangan diisi)</label>
              <input id="situs" type="text" wire:model="situs" tabindex="-1" autocomplete="off">
            </div>

            <div class="sm:col-span-2">
              <x-ppid.captcha :gambar="$gambarCaptcha" malas bintang />
            </div>

            <div class="sm:col-span-2">
              <button type="submit" wire:loading.attr="disabled" wire:target="kirim"
                class="inline-flex min-h-12 items-center gap-2 rounded-full bg-main px-7 text-sm font-semibold text-white transition hover:bg-nthmain disabled:opacity-60">
                <x-ikon name="mail" class="size-4" wire:loading.remove wire:target="kirim" />
                <x-ikon name="loader2" class="size-4 animate-spin" wire:loading wire:target="kirim" />
                Kirim pesan
              </button>
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>
</section>
