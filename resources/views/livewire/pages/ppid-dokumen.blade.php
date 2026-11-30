@use('App\Support\Ppid', 'DataPpid')

@php
  $k = DataPpid::KATEGORI[$dokumen->kategori] ?? ['label' => 'Informasi Publik', 'aksen' => 'Publik', 'definisi' => null];
  $tanggal = $dokumen->tanggal_publish ? \Illuminate\Support\Carbon::parse($dokumen->tanggal_publish)->locale('id')->translatedFormat('j F Y') : null;
  $daftar = isset(DataPpid::KATEGORI[$dokumen->kategori]) ? '/ppid/' . $dokumen->kategori : '/ppid/daftar-informasi';
@endphp

{{-- Detail dokumen informasi publik PPID (kerangka beranda; pil "Daftar Informasi" sebagai induk). --}}
<div>
  <x-kendari-kita.kerangka judul="Informasi" :aksen="$k['aksen']" :keterangan="$k['definisi']" href="/ppid/daftar-informasi" arus="true" :menu="DataPpid::MENU"
    :remah="DataPpid::remah(['Daftar Informasi', '/ppid/daftar-informasi'], [$k['label'], $daftar], ['Detail dokumen', null])" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <x-ppid.detail-dokumen
      :judul="\App\Support\Teks::judul($dokumen->judul)"
      :unduh="$dokumen->lampiran ? route('downloadDokumenPPID', $dokumen->kodeSamaran()) : null"
      :kembali="[$daftar, 'Kembali ke ' . $k['label']]"
      :lampiran="$dokumen->lampiran"
      :jumlah-unduh="(int) $dokumen->total_unduh"
      :statistik="[
        ['eye', number_format((int) $dokumen->total_lihat, 0, ',', '.') . '× dilihat'],
      ]"
      :info="[
        'Perangkat daerah' => \App\Support\Teks::judul($dokumen->user?->name),
        'Tanggal terbit' => $tanggal,
        'Kategori' => $k['label'],
      ]" />
  </x-kendari-kita.kerangka>
</div>
