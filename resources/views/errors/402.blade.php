@extends('errors::minimal')

@section('title', 'Pembayaran diperlukan')
@section('code', '402')
@section('judul')
  Layanan ini <span class="aksen">memerlukan pembayaran.</span>
@endsection
@section('keterangan', 'Permintaan Anda belum bisa diproses karena memerlukan pembayaran terlebih dahulu.')
