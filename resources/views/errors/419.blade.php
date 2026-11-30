@extends('errors::minimal', ['aksi' => 'buka-ulang'])

@section('title', 'Sesi berakhir')
@section('code', '419')
@section('judul')
  Sesi halaman ini <span class="aksen">sudah berakhir.</span>
@endsection
@section('keterangan', 'Demi keamanan, formulir yang dibiarkan terlalu lama tidak bisa dikirim. Buka ulang halamannya, lalu isi dan kirim kembali formulir Anda.')
