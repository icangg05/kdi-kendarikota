@extends('errors::minimal')

@section('title', 'Halaman tidak ditemukan')
@section('code', '404')
@section('judul')
  Halaman yang Anda cari <span class="aksen">tidak ditemukan.</span>
@endsection
@section('keterangan', 'Alamatnya mungkin salah ketik, atau halamannya sudah dipindahkan atau dihapus. Mencari berita? Gunakan pencarian di bawah.')

@section('ekstra')
  {{-- Pencarian berita seperti di hero beranda. Tanpa Alpine, jadi form GET biasa ke portal berita (tab baru). --}}
  <form action="https://berita.kendarikota.go.id/" method="get" target="_blank" role="search" class="cari">
    <x-ikon name="search" class="ikon-cari" />
    <label for="cari-berita" class="sr-only">Cari berita Kota Kendari</label>
    <input id="cari-berita" name="s" type="search" required enterkeyhint="search" autocomplete="off" placeholder="Cari berita Kota Kendari">
    <button type="submit">Cari <x-ikon name="external-link" /></button>
  </form>
  <p class="cari-catatan">Hasil dibuka di tab baru, di portal berita berita.kendarikota.go.id</p>
@endsection
