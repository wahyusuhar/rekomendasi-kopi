@extends('errors.layout')

@section('code', '419')
@section('title', 'Halaman kedaluwarsa')
@section('message', 'Halaman ini terlalu lama terbuka. Muat ulang halaman, lalu coba lagi.')

@section('actions')
    <x-button onclick="location.reload()">Muat ulang</x-button>
@endsection
