@extends('layouts.panel')

@section('title', 'Panduan Penggunaan Sistem · ULin')
@section('header_kicker', 'PUSAT BANTUAN & TUTORIAL')
@section('header_title', 'Panduan Penggunaan Sistem ULin')
@section('header_subtitle', 'Tutorial langkah demi langkah untuk setiap peran dan fitur dari pelaporan darurat hingga audit dan pengaturan sistem.')

@section('content')
    @include('partials.panduan-sistem', ['inPanel' => true])
@endsection
