{{-- Juga dipakai mode pemeliharaan: php artisan down --render="errors::503" (dirender tanpa $exception). --}}
@extends('errors::minimal', ['aksi' => 'pemeliharaan', 'tautanCepat' => false])

@section('title', 'Sedang pemeliharaan')
@section('code', '503')
@section('judul')
  Portal sedang <span class="aksen">dalam pemeliharaan.</span>
@endsection
@section('keterangan', 'Kami sedang memperbarui layanan portal kendarikota.go.id. Silakan kembali beberapa saat lagi.')
