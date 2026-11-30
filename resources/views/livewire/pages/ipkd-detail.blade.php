@use('App\Support\Ppid', 'DataPpid')

@php
  $tgl = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('j F Y') : null;
  $daftar = $dokumen->tahun_pelaporan ? route('menu-ipkd', $dokumen->tahun_pelaporan) : '/ppid/ipkd';
  $remah = $dokumen->tahun_pelaporan
    ? DataPpid::remah(['IPKD', '/ppid/ipkd'], ['Pelaporan ' . $dokumen->tahun_pelaporan, $daftar], ['Detail dokumen', null])
    : DataPpid::remah(['IPKD', '/ppid/ipkd'], ['Detail dokumen', null]);
@endphp

{{-- Detail dokumen pelaporan IPKD (kerangka beranda; pil "IPKD" sebagai induk). --}}
<div>
  <x-kendari-kita.kerangka judul="Dokumen" :aksen="'IPKD ' . ($dokumen->tahun_pelaporan ?: $tahun)" keterangan="Dokumen pelaporan IPKD Pemerintah Kota Kendari."
    href="/ppid/ipkd" arus="true" :menu="DataPpid::MENU" :remah="$remah" label-nav="Halaman PPID" :tetangga="false" ringkas>
    <x-ppid.detail-dokumen
      :judul="\App\Support\Teks::judul($dokumen->judul)"
      :unduh="$dokumen->lampiran ? route('download-ipkd', $dokumen->kodeSamaran()) : null"
      :kembali="[$daftar, 'Kembali ke daftar IPKD' . ($dokumen->tahun_pelaporan ? ' ' . $dokumen->tahun_pelaporan : '')]"
      :lampiran="$dokumen->lampiran"
      :info="[
        'Tahun pelaporan' => $dokumen->tahun_pelaporan,
        'Tanggal terbit' => $tgl($dokumen->tgl_publish),
        'Tanggal disahkan' => $tgl($dokumen->tgl_disahkan),
      ]" />
  </x-kendari-kita.kerangka>
</div>
