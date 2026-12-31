@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Formulir Berakhir')
@section('message')
    Sesi keamanan halaman telah habis (token CSRF kedaluwarsa) karena halaman terlalu lama terbuka atau sesi login diperbarui.
@endsection
@section('hint')
    Silakan muat ulang halaman lalu kirim ulang formulir Anda.
@endsection
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#059e3d] hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors">
        Muat Ulang Halaman
    </button>
@endsection
