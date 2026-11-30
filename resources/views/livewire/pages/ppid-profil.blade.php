@use('App\Support\Ppid', 'DataPpid')

@php
  $prosa = 'prose prose-slate max-w-none prose-headings:font-semibold prose-headings:tracking-tight prose-headings:text-tinta prose-p:text-slate-700 prose-a:text-nthmain prose-a:underline-offset-4 prose-strong:text-tinta prose-li:text-slate-700 prose-li:marker:text-nthmain prose-img:rounded-2xl';
  $kelasTab = 'inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-sm font-medium ring-1 ring-inset transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-nthmain';
  $tabAktif = 'bg-nthmain/10 text-main ring-nthmain/50';
  $tabPasif = 'text-slate-700 ring-black/10 hover:bg-white';
  $ids = $bagian->pluck('id')->map(fn ($id) => (string) $id)->values();
@endphp

{{-- Profil PPID sebagai tab: satu bagian tampil per tab (gambaran singkat, visi & misi, struktur, maklumat, dst.),
     tab aktif tersimpan di #bagian-{id} (tautan lama /ppid?menu={id} tetap membuka bagiannya). Pola ARIA tabs:
     panah kiri/kanan, Home/End. Di ujung tiap bagian ada tombol ke bagian berikutnya. --}}
<div>
  <x-kendari-kita.kerangka judul="Profil" aksen="PPID" keterangan="Pejabat Pengelola Informasi dan Dokumentasi Pemerintah Kota Kendari: dasar pembentukan, visi dan misi, struktur, maklumat, serta tugas dan wewenangnya."
    href="/ppid/profil" :menu="DataPpid::MENU" :remah="DataPpid::remah(['Profil PPID', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <div class="mx-auto max-w-3xl"
      x-data="{
        ids: @js($ids),
        aktif: @js($ids->first()),
        dariHash() {
          const id = (location.hash.match(/^#bagian-(\d+)$/) || [])[1];
          if (id && this.ids.includes(id)) this.aktif = id;
        },
        pilih(id, { fokus = false, gulir = false } = {}) {
          this.aktif = id;
          history.replaceState(history.state, '', '#bagian-' + id);
          this.$nextTick(() => {
            if (fokus) document.getElementById('tab-bagian-' + id)?.focus();
            if (gulir) document.getElementById('tab-profil-ppid')?.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.hasAttribute('data-henti-animasi') ? 'auto' : 'smooth' });
          });
        },
        geser(arah) {
          const i = this.ids.indexOf(this.aktif);
          this.pilih(this.ids[(i + arah + this.ids.length) % this.ids.length], { fokus: true });
        },
      }"
      x-init="dariHash()" x-on:hashchange.window="dariHash()">
      @if ($bagian->count() > 1)
        <div id="tab-profil-ppid" role="tablist" aria-label="Bagian profil PPID" x-data="deretGeser" x-on:scroll.passive="ukur()" x-on:resize.window.debounce.150ms="ukur()" :style="masker"
          x-on:keydown.arrow-right.prevent="geser(1)" x-on:keydown.arrow-left.prevent="geser(-1)"
          x-on:keydown.home.prevent="pilih(ids[0], { fokus: true })" x-on:keydown.end.prevent="pilih(ids[ids.length - 1], { fokus: true })"
          class="relative mb-6 flex scroll-mt-28 gap-2 overflow-x-auto [scrollbar-width:none] lg:mb-8 [&::-webkit-scrollbar]:hidden">
          @foreach ($bagian as $b)
            <button type="button" role="tab" id="tab-bagian-{{ $b['id'] }}" aria-controls="bagian-{{ $b['id'] }}"
              aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
              :aria-selected="(aktif === '{{ $b['id'] }}').toString()" :tabindex="aktif === '{{ $b['id'] }}' ? 0 : -1"
              x-on:click="pilih('{{ $b['id'] }}')"
              :class="{ '{{ $tabAktif }}': aktif === '{{ $b['id'] }}', '{{ $tabPasif }}': aktif !== '{{ $b['id'] }}' }"
              @class([$kelasTab, $tabAktif => $loop->first, $tabPasif => ! $loop->first])>
              <span class="inline-flex" x-show="aktif === '{{ $b['id'] }}'" @unless ($loop->first) x-cloak @endunless><x-ikon name="check" class="size-4" /></span>
              {{ $b['judul'] }}
            </button>
          @endforeach
        </div>
      @endif

      @forelse ($bagian as $b)
        <section id="bagian-{{ $b['id'] }}" role="tabpanel" aria-labelledby="tab-bagian-{{ $b['id'] }}" tabindex="0"
          x-show="aktif === '{{ $b['id'] }}'" @unless ($loop->first) x-cloak @endunless
          class="rounded-[2rem] bg-white px-5 py-7 ring-1 ring-black/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-nthmain sm:px-10 sm:py-10">
          <h2 class="text-balance text-2xl font-semibold tracking-tight text-tinta lg:text-[1.75rem]">{{ $b['judul'] }}</h2>
          @if ($b['kosong'])
            <p class="mt-3 text-slate-600">Isi bagian ini belum tersedia.</p>
          @else
            <div class="{{ $prosa }} mt-4">{!! $b['isi'] !!}</div>
          @endif
          @if ($b['lampiran'])
            <a href="{{ asset('storage/' . $b['lampiran']) }}" target="_blank" rel="noopener"
              class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold text-nthmain ring-1 ring-black/10 transition hover:bg-krem hover:ring-nthmain/30">
              <x-ikon name="file-text" class="size-4" /> Unduh dokumen {{ \App\Livewire\Pages\Ppid::namaBerkas($b['lampiran']) }}<span class="sr-only"> ({{ \App\Support\Tautan::jenis($b['lampiran']) }}, tab baru)</span>
            </a>
          @endif
          @unless ($loop->last)
            @php
              $berikut = $bagian[$loop->index + 1];
            @endphp
            <div class="mt-8 border-t border-black/[0.06] pt-5">
              <button type="button" x-on:click="pilih('{{ $berikut['id'] }}', { gulir: true })"
                class="group inline-flex min-h-11 items-center gap-2 text-left text-sm font-semibold text-nthmain">
                <span><span class="font-normal text-slate-600">Berikutnya:</span> {{ $berikut['judul'] }}</span>
                <x-ikon name="arrow-right" class="size-4 shrink-0 transition-transform group-hover:translate-x-0.5" />
              </button>
            </div>
          @endunless
        </section>
      @empty
        <p class="rounded-[2rem] bg-white px-6 py-10 text-center text-slate-600 ring-1 ring-black/5">Profil PPID belum tersedia.</p>
      @endforelse
    </div>
  </x-kendari-kita.kerangka>
</div>
