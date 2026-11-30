@extends('errors::minimal', ['aksi' => 'muat-ulang', 'tautanCepat' => false])

@section('title', 'Kesalahan server')
@section('code', '500')
@section('judul')
  Terjadi gangguan <span class="aksen">di sisi kami.</span>
@endsection
@section('keterangan', 'Maaf, server portal sedang bermasalah sehingga permintaan Anda belum bisa diproses. Coba muat ulang halaman beberapa saat lagi.')
