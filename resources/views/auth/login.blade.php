@extends('adminlte::auth.login')

@section('meta_tags')
    @include('partials.favicon')
@stop

@section('auth_header', 'Masuk Panel Admin & Panitia')

@section('auth_footer')
    <div class="text-center small">
        <a href="{{ route('voting.login') }}" class="text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Bilik Suara Siswa
        </a>
    </div>
@stop
