@php
  $tgl = fn ($t) => $t?->locale('id')->translatedFormat('j F Y');
  $tahun = (string) $laporan->tahun_anggaran;
  $info = array_filter([
    'Jenis' => $laporan->labelJenis(),
    'Tahun anggaran' => $tahun,
    'Tanggal disahkan' => $tgl($laporan->tgl_disahkan),
    'Tanggal publikasi' => $tgl($laporan->tgl_publish),
    'Keterangan' => $laporan->keterangan,
  ], fn ($nilai, $label) => filled($nilai) || in_array($label, ['Tanggal disahkan', 'Tanggal publikasi'], true), ARRAY_FILTER_USE_BOTH);
@endphp

{{-- Detail laporan keuangan (kerangka beranda tanpa pil): judul, angka diunduh/dilihat, rincian, unduh & pratinjau. --}}
<div>
  <x-kendari-kita.kerangka judul="Laporan Keuangan" :aksen="'TA ' . $tahun"
    keterangan="Laporan keuangan Pemerintah Kota Kendari yang telah diaudit BPK, beserta opini BPK, APBD, pertanggungjawabannya, dan laporan keuangan BUMD."
    :href="$urlTahun" :menu="[]" :remah="[['Laporan Keuangan', route('laporan-keuangan')], ['Tahun Anggaran ' . $tahun, $urlTahun], ['Detail dokumen', null]]"
    :tetangga="false" ringkas>
    <x-ppid.detail-dokumen
      :judul="\App\Support\Teks::judul($laporan->judul)"
      :unduh="$laporan->berkas() ? route('laporan-keuangan.unduh', $laporan->kodeSamaran()) : null"
      :kembali="[$urlTahun, 'Kembali ke Laporan Keuangan TA ' . $tahun]"
      :lampiran="$laporan->berkas()"
      :jumlah-unduh="(int) $laporan->total_unduh"
      :statistik="[
        ['eye', number_format((int) $laporan->total_lihat, 0, ',', '.') . '× dilihat'],
      ]"
      :info="$info" />
  </x-kendari-kita.kerangka>
</div>
