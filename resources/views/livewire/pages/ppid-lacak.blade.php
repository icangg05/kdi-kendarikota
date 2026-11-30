@use('App\Support\Ppid', 'DataPpid')

@php
  $jenisLabel = ['permohonan' => 'Permohonan', 'keberatan' => 'Keberatan'];
  $lencana = [
    'Pending'   => ['Sedang diproses', 'bg-amber-50 text-amber-800 ring-amber-200', 'clock'],
    'Disetujui' => ['Disetujui', 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'check-circle'],
    'Ditolak'   => ['Ditolak', 'bg-rose-50 text-rose-800 ring-rose-200', 'x-circle'],
    'Selesai'   => ['Selesai ditindaklanjuti', 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'check-circle'],
  ];
  $penjelasan = [
    'Permohonan' => [
      'Pending'   => 'Permohonan diverifikasi dan informasinya sedang disiapkan.',
      'Disetujui' => 'Informasi diberikan; jawaban atau berkasnya bisa diunduh.',
      'Ditolak'   => 'Permohonan tidak dapat dipenuhi; alasannya tertulis di catatan.',
    ],
    'Keberatan' => [
      'Pending' => 'Keberatan sedang diperiksa atasan PPID.',
      'Selesai' => 'Keberatan sudah ditindaklanjuti; tanggapannya tertulis di catatan.',
    ],
  ];
  $kelasTombol = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-5 text-sm font-semibold transition';
  $kelasLencana = 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1';
  $daftar = $hasil[$jenis] ?? [];
  $total = $hasil ? count($hasil['permohonan']) + count($hasil['keberatan']) : 0;
@endphp

{{-- Lacak status cukup dengan NIK: semua permohonan & keberatan atas NIK itu tampil sebagai daftar (tab), tiap baris
     dibuka untuk melihat linimasa status, tenggat, catatan & jawaban petugas, serta tawaran keberatan bila berhak.
     Nama disamarkan; data kontak tidak pernah dikirim. --}}
<div>
  <x-kendari-kita.kerangka judul="Lacak" aksen="Status" keterangan="Masukkan NIK pemohon untuk melihat semua permohonan informasi dan pengajuan keberatan Anda beserta status, tenggat, dan jawaban petugas."
    href="/ppid/lacak-status" :menu="DataPpid::MENU" :remah="DataPpid::remah(['Lacak Status', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <div class="grid items-start gap-5 lg:grid-cols-12 lg:gap-6">
      <section aria-labelledby="judul-form-lacak" class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:sticky lg:top-28 lg:col-span-5 lg:p-8">
        <h2 id="judul-form-lacak" class="text-xl font-semibold text-tinta">Lacak dengan NIK</h2>
        <p class="mt-1 text-sm text-slate-600">Semua permohonan dan keberatan atas NIK ini akan tampil.</p>

        <form wire:submit="lacak" class="mt-5 space-y-4">
          <x-ppid.isian nama="nik" label="NIK pemohon" wajib maxlength="16" inputmode="numeric" autocomplete="off" enterkeyhint="search"
            keterangan="16 angka sesuai KTP yang dipakai saat mengajukan." />
          <button type="submit" wire:loading.attr="disabled" wire:target="lacak" class="{{ $kelasTombol }} w-full bg-main text-white hover:bg-nthmain disabled:opacity-60">
            <span wire:loading.remove wire:target="lacak" class="inline-flex items-center gap-1.5"><x-ikon name="search" class="size-4" /> Lacak status</span>
            <span wire:loading.inline-flex wire:target="lacak" class="items-center gap-1.5"><x-ikon name="loader2" class="size-4 animate-spin" /> Memeriksa…</span>
          </button>
        </form>
        <p class="mt-4 flex gap-2 text-sm leading-relaxed text-slate-600">
          <x-ikon name="shield" class="mt-0.5 size-4 shrink-0 text-nthmain" />
          Nama ditampilkan tersamar; alamat dan nomor HP tidak ditampilkan. Jangan bagikan NIK Anda kepada orang lain.
        </p>
      </section>

      {{-- Di layar kecil hasil berada di bawah formulir: gulir ke hasil setelah melacak. --}}
      <section aria-live="polite" aria-label="Hasil pelacakan" class="scroll-mt-28 lg:col-span-7" x-data
        x-on:lacak-selesai.window="innerWidth < 1024 && $nextTick(() => $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' }))">
        @if ($hasil === null)
          <div class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:p-8">
            <h2 class="text-xl font-semibold text-tinta">Status yang mungkin tampil</h2>
            @foreach ($penjelasan as $kelompok => $isi)
              <h3 class="mt-5 text-sm font-semibold text-tinta">{{ $kelompok }}</h3>
              <ul class="mt-2.5 space-y-3 text-sm">
                @foreach ($isi as $s => $teks)
                  <li class="flex items-start gap-3">
                    <span class="{{ $kelasLencana }} {{ $lencana[$s][1] }}"><x-ikon :name="$lencana[$s][2]" class="size-3.5" />{{ $lencana[$s][0] }}</span>
                    <span class="pt-0.5 text-slate-700">{{ $teks }}</span>
                  </li>
                @endforeach
              </ul>
            @endforeach
            <p class="mt-6 text-sm text-slate-600">Belum mengajukan? <a href="/ppid/form-permohonan" wire:navigate class="font-semibold text-nthmain underline-offset-4 hover:underline">Ajukan permohonan informasi</a>.</p>
          </div>
        @elseif ($total === 0)
          <div class="rounded-[2rem] bg-white p-6 ring-1 ring-black/5 lg:p-8" wire:loading.remove wire:target="lacak">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-krem text-nthmain"><x-ikon name="search" class="size-6" /></span>
            <h2 class="mt-4 text-xl font-semibold text-tinta">Belum ada pengajuan dengan NIK ini</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-relaxed text-slate-700 marker:text-nthmain">
              <li>Periksa kembali ke-16 angka NIK <span class="font-semibold tabular-nums">•••• {{ $hasil['nikAkhir'] }}</span>.</li>
              <li>Gunakan NIK yang sama dengan yang diisi pada formulir permohonan.</li>
            </ul>
            <a href="/ppid/form-permohonan" wire:navigate class="{{ $kelasTombol }} mt-5 text-nthmain ring-1 ring-black/10 hover:bg-krem">Ajukan permohonan informasi</a>
          </div>
        @else
          <div class="overflow-hidden rounded-[2rem] bg-white ring-1 ring-black/5" wire:loading.class="opacity-60" wire:target="lacak, jenis">
            <div class="p-6 pb-5 lg:px-8 lg:pt-7">
              <p class="text-sm text-slate-600">NIK <span class="tabular-nums">•••• {{ $hasil['nikAkhir'] }}</span>@if ($hasil['nama'] !== '') · atas nama {{ $hasil['nama'] }}@endif</p>
              <h2 class="mt-0.5 text-xl font-semibold text-tinta">{{ $total }} pengajuan ditemukan</h2>
              <div role="group" aria-label="Jenis pengajuan" class="mt-4 grid grid-cols-2 gap-1 rounded-full bg-krem-tua p-1">
                @foreach ($jenisLabel as $kunci => $label)
                  <button type="button" wire:click="$set('jenis', '{{ $kunci }}')" aria-pressed="{{ $jenis === $kunci ? 'true' : 'false' }}"
                    @class([
                      'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-full px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain',
                      'bg-white text-tinta shadow-[0_4px_12px_-6px_rgb(20_22_27/0.35)] ring-1 ring-black/5' => $jenis === $kunci,
                      'text-slate-700 hover:text-tinta' => $jenis !== $kunci,
                    ])>{{ $label }} <span class="tabular-nums text-slate-600">{{ count($hasil[$kunci]) }}</span></button>
                @endforeach
              </div>
            </div>

            @if ($daftar)
              <ul class="divide-y divide-black/[0.06] border-t border-black/[0.06]">
                @foreach ($daftar as $h)
                  @php
                    $l = $lencana[$h['status']];
                    $selesai = $h['status'] !== 'Pending';
                    $langkah = [
                      ['Diajukan', $h['diajukan'], true],
                      [$jenis === 'keberatan' ? 'Diperiksa atasan PPID' : 'Diproses petugas PPID', $jenis === 'permohonan' && ! $selesai ? 'Target ' . $h['target'] . ' · batas UU ' . $h['batas'] : null, true],
                      [$selesai ? $l[0] : 'Selesai', $selesai ? null : 'Menunggu tanggapan', $selesai],
                    ];
                  @endphp
                  <li wire:key="lacak-{{ $h['kunci'] }}">
                    <details data-lacak class="group" @if (count($daftar) === 1) open @endif>
                      <summary class="flex cursor-pointer list-none items-start gap-3 px-6 py-4 transition-colors hover:bg-krem/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain lg:px-8 [&::-webkit-details-marker]:hidden">
                        <div class="min-w-0 flex-1">
                          <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                            <span class="font-semibold tabular-nums tracking-tight text-tinta">{{ $h['nomor'] }}</span>
                            <span class="{{ $kelasLencana }} {{ $l[1] }}"><x-ikon :name="$l[2]" class="size-3.5" />{{ $l[0] }}</span>
                          </div>
                          <p class="mt-1 line-clamp-2 text-sm leading-snug text-slate-600 group-open:line-clamp-none">
                            @if ($h['tanggal']) <span class="tabular-nums text-slate-700">{{ $h['tanggal'] }}</span> · @endif{{ $h['ringkas'] }}
                          </p>
                        </div>
                        <span aria-hidden="true" class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full text-slate-500 ring-1 ring-black/10 transition group-open:rotate-180 group-hover:text-nthmain">
                          <x-ikon name="chevron-down" class="size-4" />
                        </span>
                      </summary>

                      <div class="px-6 pb-6 lg:px-8">
                        <ol class="space-y-0 pt-1">
                          @foreach ($langkah as [$judul, $ket, $tercapai])
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                              @unless ($loop->last)
                                <span aria-hidden="true" class="absolute left-[11px] top-6 h-[calc(100%-1.5rem)] w-0.5 {{ $langkah[$loop->index + 1][2] ? 'bg-nthmain' : 'bg-black/10' }}"></span>
                              @endunless
                              <span aria-hidden="true" @class(['relative mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full', 'bg-nthmain text-white' => $tercapai, 'bg-white ring-2 ring-black/15' => ! $tercapai])>
                                @if ($tercapai) <x-ikon name="check" class="size-3.5" /> @endif
                              </span>
                              <div>
                                <p @class(['font-semibold', 'text-tinta' => $tercapai, 'text-slate-600' => ! $tercapai])>{{ $judul }}<span class="sr-only">{{ $tercapai ? ' (tercapai)' : ' (belum)' }}</span></p>
                                @if ($ket) <p class="text-sm text-slate-600">{{ $ket }}</p> @endif
                              </div>
                            </li>
                          @endforeach
                        </ol>

                        <dl class="mt-5 space-y-4 border-t border-black/[0.06] pt-5 text-sm">
                          @if ($jenis === 'permohonan' && $h['rincian'] !== '')
                            <div>
                              <dt class="font-semibold text-tinta">Informasi yang diminta</dt>
                              <dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $h['rincian'] }}</dd>
                            </div>
                          @endif
                          @if ($jenis === 'keberatan' && $h['alasan'] !== '')
                            <div>
                              <dt class="font-semibold text-tinta">Alasan keberatan</dt>
                              <dd class="mt-1 text-slate-700">{{ $h['alasan'] }}</dd>
                            </div>
                          @endif
                          <div>
                            <dt class="font-semibold text-tinta">Catatan petugas</dt>
                            <dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $h['catatan'] !== '' ? $h['catatan'] : ($selesai ? 'Tidak ada catatan.' : 'Belum ada; catatan tampil setelah ditanggapi.') }}</dd>
                          </div>
                        </dl>

                        @if (! empty($h['jawaban']))
                          <a href="{{ $h['jawaban'] }}" target="_blank" rel="noopener" class="{{ $kelasTombol }} mt-5 bg-main text-white hover:bg-nthmain">
                            <x-ikon name="download" class="size-4" /> Unduh jawaban<span class="sr-only"> untuk {{ $h['nomor'] }} (tab baru)</span>
                          </a>
                        @endif

                        @if ($jenis === 'permohonan')
                          @if ($h['keberatan'])
                            <p class="mt-5 rounded-2xl bg-krem px-4 py-3 text-sm text-slate-700">Keberatan untuk permohonan ini sudah diajukan · status: <b class="font-semibold text-tinta">{{ $h['keberatan'] }}</b>.
                              <button type="button" wire:click="$set('jenis', 'keberatan')" class="font-semibold text-nthmain underline-offset-4 hover:underline">Lihat keberatan</button></p>
                          @elseif ($h['status'] === 'Ditolak' || $h['lewatBatas'])
                            <div class="mt-5 rounded-2xl bg-krem px-4 py-4 text-sm leading-relaxed text-slate-700">
                              <p><b class="font-semibold text-tinta">{{ $h['status'] === 'Ditolak' ? 'Tidak setuju dengan keputusan ini?' : 'Belum ditanggapi melewati batas waktu?' }}</b>
                                Anda berhak mengajukan keberatan kepada atasan PPID (UU 14/2008 Pasal 35).</p>
                              <a href="{{ route('form-keberatan', ['no_registrasi' => $h['nomor']]) }}" wire:navigate class="{{ $kelasTombol }} mt-3 text-nthmain ring-1 ring-black/10 hover:bg-white">Ajukan keberatan<span class="sr-only"> untuk {{ $h['nomor'] }}</span></a>
                            </div>
                          @endif
                        @endif
                      </div>
                    </details>
                  </li>
                @endforeach
              </ul>
            @else
              <div class="border-t border-black/[0.06] px-6 py-8 text-center text-sm text-slate-700 lg:px-8">
                @if ($jenis === 'keberatan')
                  <p class="font-semibold text-tinta">Belum ada keberatan dengan NIK ini.</p>
                  <p class="mx-auto mt-1 max-w-sm text-slate-600">Keberatan bisa diajukan bila permohonan ditolak, tidak ditanggapi, atau melewati batas waktu.</p>
                @else
                  <p class="font-semibold text-tinta">Belum ada permohonan dengan NIK ini.</p>
                @endif
              </div>
            @endif
          </div>
        @endif
      </section>
    </div>
  </x-kendari-kita.kerangka>
</div>
