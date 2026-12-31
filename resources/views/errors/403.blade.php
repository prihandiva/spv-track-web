@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('message')
    {{ $exception->getMessage() ?: 'Akun Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan aksi ini.' }}
@endsection
@section('hint')
    Jika Anda seharusnya memiliki akses ke modul ini, silakan hubungi <strong>Superadmin</strong> untuk penyesuaian role pengguna.
@endsection
