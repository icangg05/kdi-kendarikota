@use('App\Support\Ppid', 'DataPpid')
@use('App\Livewire\Pages\FormKeberatan', 'Form')

@php
  $kelasTombol = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $kelasBagian = 'rounded-[2rem] bg-white p-6 ring-1 ring-black/5 sm:p-8';
  $kelasJudulBagian = 'text-xl font-semibold text-tinta';
  $kelasPilihan = 'flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl px-4 py-3 text-sm leading-snug text-tinta ring-1 ring-black/10 transition hover:bg-krem has-[:checked]:bg-nthmain/10 has-[:checked]:ring-nthmain/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-nthmain';
  $kelasPermohonan = 'flex cursor-pointer items-start gap-3 rounded-2xl px-4 py-3.5 ring-1 ring-black/10 transition hover:bg-krem has-[:checked]:bg-nthmain/10 has-[:checked]:ring-2 has-[:checked]:ring-nthmain/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-nthmain has-[:disabled]:cursor-not-allowed has-[:disabled]:bg-krem/50 has-[:disabled]:hover:bg-krem/50';
  $lencana = [
    'Pending'   => ['Sedang diproses', 'bg-amber-50 text-amber-800 ring-amber-200', 'clock'],
    'Disetujui' => ['Disetujui', 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'check-circle'],
    'Ditolak'   => ['Ditolak', 'bg-rose-50 text-rose-800 ring-rose-200', 'x-circle'],
  ];
  $sudahCari = $nikTerverifikasi !== '';
@endphp

{{-- Form pengajuan keberatan berbasis NIK: masukkan NIK → semua permohonan atas NIK itu tampil (nama tersamar) → pilih
     satu → isian keberatan tampil. Data kuasa opsional dan terlipat. --}}
<div>
  <x-kendari-kita.kerangka judul="Pengajuan" aksen="Keberatan" keterangan="Ajukan keberatan kepada atasan PPID bila permohonan ditolak, tidak ditanggapi, atau melewati batas waktu (UU 14/2008 Pasal 35)."
    href="/ppid" arus="true" :menu="DataPpid::MENU" :remah="DataPpid::remah(['Pengajuan keberatan', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <div class="mx-auto max-w-3xl">
      @if ($terkirim)
        <section role="status" aria-labelledby="judul-keberatan-terkirim" class="mb-6 rounded-[2rem] bg-main p-6 text-white sm:p-8">
          <p class="flex items-center gap-2 text-sm font-semibold text-white/80"><x-ikon name="check-circle" class="size-5 text-emerald-300" /> Keberatan terkirim</p>
          <h2 id="judul-keberatan-terkirim" class="mt-3 text-xl font-semibold">Keberatan untuk {{ $nomorTerkirim }} sudah kami terima</h2>
          <p class="mt-2 max-w-prose text-sm leading-relaxed text-white/80">Atasan PPID akan memeriksa dan menanggapinya. Pantau statusnya di Lacak Status dengan NIK Anda.</p>
          <a href="{{ route('ppid-lacak', ['jenis' => 'keberatan']) }}" wire:navigate class="{{ $kelasTombol }} mt-5 bg-white text-main hover:bg-krem">
            <x-ikon name="search" class="size-4" /> Lacak keberatan
          </a>
        </section>
      @endif

      <form wire:submit="kirim" class="space-y-5">
        <section aria-labelledby="judul-pilih-permohonan" class="{{ $kelasBagian }}">
          <h2 id="judul-pilih-permohonan" class="{{ $kelasJudulBagian }}">Permohonan yang diajukan keberatan</h2>
          <p class="mt-1 text-sm text-slate-600">Masukkan NIK yang dipakai saat mengajukan permohonan; semua permohonan Anda akan tampil untuk dipilih.</p>
          <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-start">
            <div class="min-w-0 flex-1">
              <x-ppid.isian nama="nik" label="NIK pemohon" wajib maxlength="16" inputmode="numeric" autocomplete="off" enterkeyhint="search"
                :disabled="$sudahCari" wire:keydown.enter.prevent="cariPermohonan" />
            </div>
            @if ($sudahCari)
              <button type="button" wire:click="ulang" class="{{ $kelasTombol }} text-nthmain ring-1 ring-black/10 hover:bg-krem sm:mt-7">
                <x-ikon name="refresh-ccw" class="size-4" /> Ganti NIK
              </button>
            @else
              <button type="button" wire:click="cariPermohonan" wire:loading.attr="disabled" wire:target="cariPermohonan" class="{{ $kelasTombol }} bg-main text-white hover:bg-nthmain disabled:opacity-60 sm:mt-7">
                <span wire:loading.remove wire:target="cariPermohonan" class="inline-flex items-center gap-1.5"><x-ikon name="search" class="size-4" /> Cari permohonan</span>
                <span wire:loading.inline-flex wire:target="cariPermohonan" class="items-center gap-1.5"><x-ikon name="loader2" class="size-4 animate-spin" /> Mencari…</span>
              </button>
            @endif
          </div>

          @if ($sudahCari)
            @if ($daftar === [])
              <div role="status" class="mt-5 rounded-2xl bg-krem px-4 py-4 text-sm leading-relaxed text-slate-700">
                <p class="font-semibold text-tinta">Belum ada permohonan dengan NIK •••• {{ substr($nikTerverifikasi, -4) }}.</p>
                <p class="mt-1">Keberatan diajukan atas permohonan informasi yang sudah Anda kirim. Periksa kembali NIK, atau
                  <a href="/ppid/form-permohonan" wire:navigate class="font-semibold text-nthmain underline-offset-4 hover:underline">ajukan permohonan informasi</a> terlebih dahulu.</p>
              </div>
            @else
              <fieldset class="mt-6" @if ($errors->has('pilihan')) aria-describedby="galat-pilihan" @endif>
                <legend class="text-sm font-semibold text-tinta">
                  {{ count($daftar) }} permohonan{{ $namaSamar !== '' ? ' atas nama ' . $namaSamar : '' }}. Pilih satu:
                </legend>
                <div class="mt-3 space-y-2">
                  @foreach ($daftar as $d)
                    @php
                      $l = $lencana[$d['status']];
                      $selesai = $d['keberatan'] === 'Selesai';
                    @endphp
                    <label wire:key="pilih-{{ $d['nomor'] }}" class="{{ $kelasPermohonan }}">
                      <input type="radio" wire:model.live="pilihan" name="pilihan" value="{{ $d['nomor'] }}" @disabled($selesai) class="mt-1 size-4 shrink-0 accent-[#1A5590]" />
                      <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                          <span @class(['font-semibold tabular-nums tracking-tight', 'text-tinta' => ! $selesai, 'text-slate-600' => $selesai])>{{ $d['nomor'] }}</span>
                          <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $l[1] }}"><x-ikon :name="$l[2]" class="size-3.5" />{{ $l[0] }}</span>
                        </span>
                        <span class="mt-1 block text-sm leading-snug text-slate-600">@if ($d['tanggal']) <span class="tabular-nums text-slate-700">{{ $d['tanggal'] }}</span> · @endif{{ $d['ringkas'] }}</span>
                        @if ($selesai)
                          <span class="mt-1.5 block text-sm text-slate-700">Keberatannya sudah selesai ditindaklanjuti; tanggapannya ada di <a href="{{ route('ppid-lacak', ['jenis' => 'keberatan']) }}" wire:navigate class="font-semibold text-nthmain underline-offset-4 hover:underline">Lacak Status</a>.</span>
                        @elseif ($d['keberatan'] === 'Diproses')
                          <span class="mt-1.5 block text-sm text-amber-800">Keberatan sedang diproses; mengirim lagi akan memperbarui isinya.</span>
                        @endif
                      </span>
                    </label>
                  @endforeach
                </div>
                @error('pilihan') <p id="galat-pilihan" class="mt-2 flex items-start gap-1.5 text-sm font-medium text-rose-700"><x-ikon name="alert-circle" class="mt-0.5 size-4 shrink-0" />{{ $message }}</p> @enderror
              </fieldset>
            @endif
          @endif
        </section>

        @if ($dipilih)
          {{-- Isian tampil setelah permohonan dipilih; digulir ke sini bila berada di bawah layar. --}}
          <div class="scroll-mt-28 space-y-5"
            x-init="$nextTick(() => $el.getBoundingClientRect().top > innerHeight * 0.7 && $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' }))">
            <section aria-labelledby="judul-isi-keberatan" class="{{ $kelasBagian }}">
              <h2 id="judul-isi-keberatan" class="{{ $kelasJudulBagian }}">Isi keberatan</h2>
              <p class="mt-1 text-sm text-slate-600">Untuk permohonan <b class="font-semibold tabular-nums text-tinta">{{ $dipilih['nomor'] }}</b>{{ $dipilih['tanggal'] ? ', diajukan ' . $dipilih['tanggal'] : '' }}.</p>
              <div class="mt-5 space-y-5">
                <fieldset @if ($errors->has('alasan')) aria-describedby="galat-alasan" @endif>
                  <legend class="mb-2 text-sm font-semibold text-tinta">Alasan keberatan</legend>
                  <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (Form::ALASAN as $al)
                      <label class="{{ $kelasPilihan }}"><input type="radio" wire:model="alasan" name="alasan" value="{{ $al }}" required class="mt-0.5 size-4 shrink-0 accent-[#1A5590]" /> {{ $al }}</label>
                    @endforeach
                  </div>
                  @error('alasan') <p id="galat-alasan" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p> @enderror
                </fieldset>
                <x-ppid.isian nama="kasus_posisi" label="Uraian keberatan (kasus posisi)" jenis="textarea" :rows="4" wajib keterangan="Ceritakan singkat apa yang terjadi dengan permohonan Anda dan tanggapan yang diterima." />
                <x-ppid.isian nama="tujuan_penggunaan" label="Tujuan penggunaan informasi" jenis="textarea" :rows="3" wajib />
              </div>
            </section>

            <section aria-labelledby="judul-kontak-keberatan" class="{{ $kelasBagian }}">
              <h2 id="judul-kontak-keberatan" class="{{ $kelasJudulBagian }}">Kontak pemohon</h2>
              <p class="mt-1 text-sm text-slate-600">Untuk menyampaikan tanggapan atas keberatan Anda.</p>
              <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-ppid.isian nama="alamat_pemohon" label="Alamat" jenis="textarea" :rows="3" wajib autocomplete="street-address" /></div>
                <x-ppid.isian nama="pekerjaan" label="Pekerjaan" wajib autocomplete="organization-title" />
                <x-ppid.isian nama="no_hp_pemohon" label="No. HP" type="tel" inputmode="tel" wajib autocomplete="tel" />
              </div>

              {{-- Kuasa pemohon: opsional, terlipat. --}}
              <details class="group mt-6 rounded-2xl ring-1 ring-black/10" @if ($nama_kuasa_pemohon || $errors->hasAny(['nama_kuasa_pemohon', 'alamat_kuasa_pemohon', 'no_hp_kuasa_pemohon'])) open @endif>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-2xl px-4 text-sm font-semibold text-tinta hover:bg-krem [&::-webkit-details-marker]:hidden">
                  Diwakili kuasa? <span class="font-normal text-slate-600">(opsional)</span>
                  <x-ikon name="chevron-down" class="ml-auto size-4 text-slate-500 transition group-open:rotate-180" />
                </summary>
                <div class="grid gap-5 px-4 pb-5 pt-2 sm:grid-cols-2">
                  <div class="sm:col-span-2"><x-ppid.isian nama="nama_kuasa_pemohon" label="Nama kuasa pemohon" /></div>
                  <div class="sm:col-span-2"><x-ppid.isian nama="alamat_kuasa_pemohon" label="Alamat kuasa pemohon" jenis="textarea" :rows="2" /></div>
                  <x-ppid.isian nama="no_hp_kuasa_pemohon" label="No. HP kuasa pemohon" type="tel" inputmode="tel" />
                </div>
              </details>
            </section>

            <section aria-label="Kirim keberatan" class="{{ $kelasBagian }}">
              <x-ppid.captcha :gambar="$gambarCaptcha" />
              <button type="submit" wire:loading.attr="disabled" wire:target="kirim" class="{{ $kelasTombol }} mt-6 w-full bg-main text-white hover:bg-nthmain disabled:opacity-60 sm:w-auto">
                <span wire:loading.remove wire:target="kirim" class="inline-flex items-center gap-1.5"><x-ikon name="file-question" class="size-4" /> Kirim keberatan</span>
                <span wire:loading.inline-flex wire:target="kirim" class="items-center gap-1.5"><x-ikon name="loader2" class="size-4 animate-spin" /> Mengirim…</span>
              </button>
            </section>
          </div>
        @elseif ($sudahCari && $daftar !== [])
          <p class="flex items-center gap-2 px-2 text-sm text-slate-600"><x-ikon name="arrow-up-right" class="size-4 -rotate-45 text-nthmain" /> Isian keberatan tampil setelah Anda memilih permohonan.</p>
        @endif
      </form>
    </div>
  </x-kendari-kita.kerangka>
</div>
