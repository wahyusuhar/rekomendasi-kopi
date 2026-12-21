@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Terjadi kesalahan')
@section('message', 'Maaf, sistem sedang bermasalah. Beri tahu petugas, lalu coba lagi sebentar lagi.')
