@props([
  'id',
  'label',           // nama isian untuk pembaca layar; label terlihat dari komponen admin.isian (untuk = id ini)
  'opsi' => [],      // [nilai => label] (mis. Model::pluck('nama', 'id')) atau [nilai => ['label' => …, 'keterangan' => …]]
  'kosong' => null,  // teks tombol saat belum memilih, tidak ikut daftar (mis. "Pilih jabatan")
  'semua' => null,   // opsi bernilai kosong yang bisa dipilih (mis. "Tidak terkait OPD")
  'nilai' => null,   // nilai awal (sebelum Alpine/Livewire menyambung)
  'cari' => 'Cari…', // placeholder kolom cari
])

@php
  $data = collect($opsi)->map(fn ($o, $v) => is_array($o)
    ? ['v' => (string) $v, 'l' => (string) $o['label'], 'k' => $o['keterangan'] ?? null, 'n' => null]
    : ['v' => (string) $v, 'l' => (string) $o, 'k' => null, 'n' => null])->values();
  if ($semua !== null) {
    $data->prepend(['v' => '', 'l' => $semua, 'k' => null, 'n' => null]);
  }
  $terpilih = $data->firstWhere('v', (string) ($nilai ?? ''));
  $model = $attributes->wire('model')->value();
  $galat = $model && $errors->has($model);
@endphp

{{-- Pilihan bersaringan versi panel admin; logika Alpine "pilihCari" sama dengan komponen pilih-cari situs publik
     (resources/js/pilih-cari.js). Pasang wire:model di sini (x-modelable="nilai"). --}}
<div x-data="pilihCari({ id: @js($id), opsi: @js($data), nilai: @js((string) ($nilai ?? '')), kosong: @js($kosong) })" x-modelable="nilai"
  x-on:keydown.escape="buka && ($event.stopPropagation(), tutup())" x-on:focusout="$root.contains($event.relatedTarget) || tutup(false)" x-on:click.outside="tutup(false)"
  {{ $attributes->class('adm-pilih-cari') }}>
  <span id="{{ $id }}-label" class="adm-sr">{{ $label }}</span>
  <button type="button" id="{{ $id }}" x-ref="tombol" class="adm-pilihan adm-pilih-cari__tombol" aria-haspopup="listbox" aria-expanded="false" :aria-expanded="buka.toString()"
    aria-controls="{{ $id }}-panel" aria-labelledby="{{ $id }}-label {{ $id }}-nilai" @if ($galat) aria-invalid="true" aria-describedby="{{ $id }}-galat" @endif
    x-on:click="buka ? tutup() : bukaPanel()" x-on:keydown.arrow-down.prevent="bukaPanel()" x-on:keydown.arrow-up.prevent="bukaPanel()">
    <span id="{{ $id }}-nilai" @class(['adm-pilih-cari__nilai', 'kosong' => ! $terpilih]) :class="{ kosong: !terpilih }" x-text="labelTerpilih">{{ $terpilih['l'] ?? $kosong ?? $data->first()['l'] ?? '' }}</span>
  </button>

  <div id="{{ $id }}-panel" x-ref="panel" class="adm-pilih-cari__panel" x-show="buka" x-cloak x-transition.opacity.duration.120ms>
    <div class="adm-pilih-cari__cari">
      <x-ikon name="search" />
      <input x-ref="cari" type="text" class="adm-masukan" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="{{ $id }}-daftar" :aria-activedescendant="aktifId"
        aria-label="{{ $cari }}" placeholder="{{ $cari }}" autocomplete="off" enterkeyhint="done" x-model="kata" x-on:input="aktif = 0"
        x-on:keydown.arrow-down.prevent="gerak(1)" x-on:keydown.arrow-up.prevent="gerak(-1)" x-on:keydown.home.prevent="ujung(false)" x-on:keydown.end.prevent="ujung(true)"
        x-on:keydown.enter.prevent="pilihAktif()" x-on:keydown.tab="tutup(false)">
    </div>
    <ul id="{{ $id }}-daftar" x-ref="daftar" role="listbox" aria-labelledby="{{ $id }}-label" class="adm-pilih-cari__daftar" x-on:mousedown.prevent>
      <template x-for="(o, i) in tersaring" :key="o.v">
        <li :id="'{{ $id }}-o-' + i" :data-i="i" role="option" :aria-selected="(o.v === String(nilai ?? '')).toString()" x-on:click="pilih(o)" x-on:mousemove="aktif = i"
          class="adm-pilih-cari__opsi" :class="i === aktif ? 'aktif' : ''">
          <x-ikon name="check" />
          <span x-text="o.l"></span>
          <small x-show="o.k" x-text="o.k"></small>
        </li>
      </template>
      <li x-show="!tersaring.length" role="presentation" class="adm-pilih-cari__nihil">Tidak ada yang cocok dengan “<span x-text="kata"></span>”.</li>
    </ul>
  </div>
</div>
