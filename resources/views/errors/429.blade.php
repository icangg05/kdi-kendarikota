@extends('errors::minimal')

@section('title', 'Terlalu banyak permintaan')
@section('code', '429')
@section('judul')
  Mohon tunggu <span class="aksen">sebentar.</span>
@endsection
@section('keterangan', 'Ada terlalu banyak permintaan dari perangkat Anda dalam waktu singkat. Demi menjaga layanan tetap lancar, permintaan berikutnya ditahan sementara. Silakan coba lagi nanti.')
