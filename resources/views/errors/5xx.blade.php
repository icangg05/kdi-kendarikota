{{-- Cadangan untuk kode 5xx yang tidak punya halaman sendiri (502, 504, dan lainnya). --}}
@extends('errors::minimal', ['aksi' => 'muat-ulang', 'tautanCepat' => false])

@section('title', 'Layanan terganggu')
@section('code', isset($exception) ? $exception->getStatusCode() : '500')
@section('judul')
  Layanan sedang <span class="aksen">terganggu.</span>
@endsection
@section('keterangan', 'Server portal sedang tidak dapat melayani permintaan Anda. Coba muat ulang halaman beberapa saat lagi.')
