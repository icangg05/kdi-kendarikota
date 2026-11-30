{{-- Cadangan untuk kode 4xx yang tidak punya halaman sendiri (400, 405, 413, dan lainnya). --}}
@extends('errors::minimal')

@section('title', 'Permintaan tidak dapat diproses')
@section('code', isset($exception) ? $exception->getStatusCode() : '400')
@section('judul')
  Permintaan ini <span class="aksen">tidak dapat diproses.</span>
@endsection
@section('keterangan', 'Ada yang tidak sesuai dengan permintaan Anda. Periksa kembali alamat halaman, atau kembali ke beranda.')
