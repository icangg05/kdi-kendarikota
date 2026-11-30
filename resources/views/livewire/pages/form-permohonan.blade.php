@use('App\Support\Ppid', 'DataPpid')
@use('App\Livewire\Pages\FormPermohonan', 'Form')

@php
  $kelasTombol = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $kelasBagian = 'rounded-[2rem] bg-white p-6 ring-1 ring-black/5 sm:p-8';
  $kelasJudulBagian = 'text-xl font-semibold text-tinta';
  // Pilihan radio sebagai kartu yang mudah diketuk (min 44px).
  $kelasPilihan = 'flex min-h-11 cursor-pointer items-center gap-3 rounded-2xl px-4 py-2.5 text-sm text-tinta ring-1 ring-black/10 transition hover:bg-krem has-[:checked]:bg-nthmain/10 has-[:checked]:ring-nthmain/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-nthmain';
@endphp

{{-- Form permohonan informasi publik dalam dunia beranda: janji layanan, isian per bagian (identitas, informasi yang
     diminta, cara menerima), bukti nomor registrasi yang bisa disalin setelah terkirim. --}}
<div>
  <x-kendari-kita.kerangka judul="Permohonan" aksen="Informasi" keterangan="Ajukan permohonan informasi publik kepada PPID Pemerintah Kota Kendari."
    href="/ppid" arus="true" :menu="DataPpid::MENU" :remah="DataPpid::remah(['Permohonan informasi', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <div class="mx-auto max-w-3xl">
      @if ($terkirim)
        {{-- Bukti permohonan: nomor registrasi dipakai untuk keberatan; status dilacak dengan NIK. --}}
        <section role="status" aria-labelledby="judul-terkirim" class="mb-6 rounded-[2rem] bg-main p-6 text-white sm:p-8" x-data="{ tersalin: false }">
          <p class="flex items-center gap-2 text-sm font-semibold text-white/80"><x-ikon name="check-circle" class="size-5 text-emerald-300" /> Permohonan terkirim</p>
          <h2 id="judul-terkirim" class="mt-3 text-sm text-white/75">Nomor registrasi Anda</h2>
          <p class="mt-1 font-mono text-3xl font-semibold tracking-wider sm:text-4xl">{{ $terkirim }}</p>
          <p class="mt-3 max-w-prose text-sm leading-relaxed text-white/80">Simpan nomor ini (misalnya tangkapan layar); nomor ini diperlukan bila Anda mengajukan keberatan. Statusnya bisa dilacak kapan saja dengan NIK Anda.</p>
          <div class="mt-5 flex flex-wrap gap-2">
            <button type="button" x-on:click="navigator.clipboard?.writeText(@js($terkirim)).then(() => { tersalin = true; setTimeout(() => tersalin = false, 2500) })"
              class="{{ $kelasTombol }} bg-white text-main hover:bg-krem">
              <x-ikon name="clipboard-check" class="size-4" /> <span aria-live="polite" x-text="tersalin ? 'Nomor disalin' : 'Salin nomor'">Salin nomor</span>
            </button>
            <a href="{{ route('ppid-lacak') }}" wire:navigate class="{{ $kelasTombol }} text-white ring-1 ring-white/30 hover:bg-white/10">
              <x-ikon name="search" class="size-4" /> Lacak status
            </a>
          </div>
        </section>
      @endif

      <p class="mb-6 flex gap-3 rounded-2xl bg-white px-4 py-3.5 text-sm leading-relaxed text-slate-700 ring-1 ring-black/5 lg:px-5">
        <x-ikon name="clock" class="mt-0.5 size-5 shrink-0 text-nthmain" />
        <span>Permohonan diverifikasi dalam <b class="font-semibold text-tinta">1×24 jam</b>; informasi disediakan paling lama <b class="font-semibold text-tinta">{{ DataPpid::HARI_TARGET }} hari</b>
          (batas menurut UU 14/2008: {{ DataPpid::HARI_KERJA_BATAS }} hari kerja). Pantau lewat <a href="/ppid/lacak-status" wire:navigate class="font-semibold text-nthmain underline-offset-4 hover:underline">Lacak Status</a>.</span>
      </p>

      <form wire:submit="kirim" class="space-y-5">
        <section aria-labelledby="judul-identitas" class="{{ $kelasBagian }}">
          <h2 id="judul-identitas" class="{{ $kelasJudulBagian }}">Identitas pemohon</h2>
          <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-ppid.isian nama="nama_pemohon" label="Nama pemohon (pribadi atau badan hukum)" wajib autocomplete="name" /></div>
            <x-ppid.isian nama="nomor_ktp" label="NIK (nomor KTP)" wajib maxlength="16" inputmode="numeric" autocomplete="off" keterangan="16 angka; dipakai untuk melacak status permohonan." />
            <div>
              <label for="foto_ktp" class="mb-1.5 block text-sm font-semibold text-tinta">Foto KTP</label>
              <input id="foto_ktp" type="file" wire:model="foto_ktp" wire:key="foto-ktp-{{ $iterasiUnggah }}" accept="image/png,image/jpeg" required
                @if ($errors->has('foto_ktp')) aria-invalid="true" aria-describedby="galat-foto_ktp" @endif
                class="block w-full rounded-2xl bg-white text-sm text-slate-700 ring-1 ring-black/15 file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-full file:border-0 file:bg-krem file:px-4 file:text-sm file:font-semibold file:text-main hover:file:bg-krem-tua" />
              <p wire:loading wire:target="foto_ktp" class="mt-1.5 text-sm text-slate-600">Mengunggah…</p>
              <p class="mt-1.5 text-sm text-slate-600">JPG atau PNG.</p>
              @error('foto_ktp') <p id="galat-foto_ktp" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2"><x-ppid.isian nama="nomor_pengesahan" label="Nomor pengesahan badan hukum" keterangan="Isi bila pemohon adalah badan hukum." /></div>
            <div class="sm:col-span-2"><x-ppid.isian nama="alamat" label="Alamat" jenis="textarea" :rows="3" wajib autocomplete="street-address" /></div>
            <x-ppid.isian nama="pekerjaan" label="Pekerjaan" wajib autocomplete="organization-title" />
            <x-ppid.isian nama="no_hp" label="No. HP" wajib type="tel" inputmode="tel" autocomplete="tel" />
            <div class="sm:col-span-2"><x-ppid.isian nama="email" label="Email" wajib type="email" autocomplete="email" /></div>
          </div>
        </section>

        <section aria-labelledby="judul-informasi" class="{{ $kelasBagian }}">
          <h2 id="judul-informasi" class="{{ $kelasJudulBagian }}">Informasi yang diminta</h2>
          <div class="mt-5 space-y-5">
            <x-ppid.isian nama="rincian_informasi" label="Rincian informasi yang dibutuhkan" jenis="textarea" :rows="4" wajib keterangan="Sebutkan dokumen atau data selengkap mungkin, misalnya tahun dan perangkat daerahnya." />
            <x-ppid.isian nama="tujuan_permohonan" label="Tujuan penggunaan informasi" jenis="textarea" :rows="3" wajib />
          </div>
        </section>

        <section aria-labelledby="judul-cara" class="{{ $kelasBagian }}">
          <h2 id="judul-cara" class="{{ $kelasJudulBagian }}">Cara menerima informasi</h2>
          <div class="mt-5 space-y-6">
            @foreach ([
              ['cara_memperoleh_informasi', 'Cara memperoleh informasi', Form::CARA_MEMPEROLEH, 'grid-cols-2 sm:grid-cols-4'],
              ['mendapatkan_salinan', 'Bentuk salinan informasi', Form::SALINAN, 'grid-cols-2'],
            ] as [$nama, $judul, $opsi, $grid])
              <fieldset @if ($errors->has($nama)) aria-describedby="galat-{{ $nama }}" @endif>
                <legend class="mb-2 text-sm font-semibold text-tinta">{{ $judul }}</legend>
                <div class="grid gap-2 {{ $grid }}">
                  @foreach ($opsi as $o)
                    <label class="{{ $kelasPilihan }}"><input type="radio" wire:model="{{ $nama }}" name="{{ $nama }}" value="{{ $o }}" required class="size-4 accent-[#1A5590]" /> {{ $o }}</label>
                  @endforeach
                </div>
                @error($nama) <p id="galat-{{ $nama }}" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p> @enderror
              </fieldset>
            @endforeach

            <div>
              <label for="cara_mendapatkan_salinan" class="mb-1.5 block text-sm font-semibold text-tinta">Cara menerima salinan</label>
              <div class="relative sm:max-w-sm">
                <select id="cara_mendapatkan_salinan" wire:model="cara_mendapatkan_salinan" required @if ($errors->has('cara_mendapatkan_salinan')) aria-invalid="true" aria-describedby="galat-cara_mendapatkan_salinan" @endif
                  @class(['h-12 w-full appearance-none rounded-full border-0 bg-white pl-4 pr-10 text-base text-tinta ring-1 focus:ring-2', 'ring-rose-600 focus:ring-rose-600' => $errors->has('cara_mendapatkan_salinan'), 'ring-black/15 focus:ring-nthmain' => ! $errors->has('cara_mendapatkan_salinan')])>
                  <option value="">Pilih cara</option>
                  @foreach (Form::CARA_SALINAN as $c)
                    <option value="{{ $c }}">{{ $c }}</option>
                  @endforeach
                </select>
                <x-ikon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
              </div>
              @error('cara_mendapatkan_salinan') <p id="galat-cara_mendapatkan_salinan" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p> @enderror
            </div>
          </div>
        </section>

        <section aria-label="Kirim permohonan" class="{{ $kelasBagian }}">
          <x-ppid.captcha :gambar="$gambarCaptcha" />
          <button type="submit" wire:loading.attr="disabled" wire:target="kirim, foto_ktp" class="{{ $kelasTombol }} mt-6 w-full bg-main text-white hover:bg-nthmain disabled:opacity-60 sm:w-auto">
            <span wire:loading.remove wire:target="kirim" class="inline-flex items-center gap-1.5"><x-ikon name="file-text" class="size-4" /> Kirim permohonan</span>
            <span wire:loading.inline-flex wire:target="kirim" class="items-center gap-1.5"><x-ikon name="loader2" class="size-4 animate-spin" /> Mengirim…</span>
          </button>
        </section>
      </form>
    </div>
  </x-kendari-kita.kerangka>
</div>
