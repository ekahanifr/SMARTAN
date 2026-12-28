@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $role = $user?->role ?? 'user';
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Selamat Datang, {{ $user->name ?? 'Pengguna' }}!</h1>
        <p class="mt-1 text-sm text-slate-500">Anda login sebagai <span
                class="font-bold uppercase">{{ $role }}</span> di sistem distribusi hasil panen SMARTAN.</p>

        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Akun</p>
                <p class="mt-1 text-sm font-bold {{ $user?->is_verified ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $user?->is_verified ? 'Aktif & Terverifikasi' : 'Menunggu Verifikasi' }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Username</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $user->username ?? '-' }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Telepon</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $user->phone ?? '-' }}</p>
            </div>
        </div>
    </div>
@endsection
