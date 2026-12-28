<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SMARTAN') — Distribusi Hasil Panen</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
    @stack('head')
</head>

<body class="h-full flex flex-col">
    @php
        $user = auth()->user();
        $role = $user?->role ?? 'user';
        $roleBadge = match ($role) {
            'admin'     => 'bg-purple-100 text-purple-800',
            'petani'    => 'bg-emerald-100 text-emerald-800',
            'pengantar' => 'bg-blue-100 text-blue-800',
            'pengepul'  => 'bg-amber-100 text-amber-800',
            default     => 'bg-slate-100 text-slate-800',
        };
    @endphp

    <!-- Top Header Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-3">
                    <span class="text-2xl font-black text-emerald-600 tracking-tight">🌾 SMARTAN</span>
                    <span class="px-3 py-1 text-xs font-bold rounded-full uppercase tracking-wide {{ $roleBadge }}">
                        {{ $role }}
                    </span>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-bold text-slate-900">{{ $user->name ?? 'Pengguna' }}</p>
                        <p class="text-xs text-slate-500">{{ $user->email ?? '' }}</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 text-sm font-semibold rounded-xl text-white bg-red-600 hover:bg-red-700 shadow-sm transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <!-- Navbar per Role -->
    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex space-x-6 overflow-x-auto">
            @if ($role === 'admin')
                <a href="{{ route('admin.dashboard') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.dashboard') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Ringkasan
                </a>
                <a href="{{ route('admin.verification.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.verification.*') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Verifikasi Akun (KYC)
                </a>
                <a href="{{ route('admin.stock-approvals.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.stock-approvals.*') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Approval Stok &amp; Harga
                </a>
                <a href="{{ route('admin.disputes.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.disputes.*') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Pusat Sengketa
                </a>
                <a href="{{ route('admin.monitoring.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.monitoring.*') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Monitoring Tracking
                </a>
                <a href="{{ route('admin.accommodations.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('admin.accommodations.*') ? 'border-purple-600 text-purple-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Kelola Akomodasi
                </a>

            @elseif ($role === 'petani')
                <a href="{{ route('petani.dashboard') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('petani.dashboard') ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Dashboard
                </a>
                <a href="{{ route('petani.stocks.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('petani.stocks.*') ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Stok Hasil Panen
                </a>
                <a href="{{ route('petani.orders.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('petani.orders.*') ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Order Masuk
                </a>

            @elseif ($role === 'pengantar')
                <a href="{{ route('pengantar.dashboard') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengantar.dashboard') ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Dashboard
                </a>
                <a href="{{ route('pengantar.shipments.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengantar.shipments.*') ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Tugas Penjemputan
                </a>

            @elseif ($role === 'pengepul')
                <a href="{{ route('pengepul.dashboard') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengepul.dashboard') ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Dashboard
                </a>
                <a href="{{ route('pengepul.catalog.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengepul.catalog.*') ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Katalog &amp; Pesan
                </a>
                <a href="{{ route('pengepul.orders.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengepul.orders.*') ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Pesanan Saya
                </a>
                <a href="{{ route('pengepul.qc.index') }}"
                    class="py-3.5 text-sm font-semibold border-b-2 {{ request()->routeIs('pengepul.qc.*') ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-600 hover:text-slate-900' }} whitespace-nowrap">
                    Penerimaan &amp; QC
                </a>
            @endif
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-semibold shadow-sm">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm font-semibold shadow-sm">
                {{ session('error') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-semibold shadow-sm">
                {{ session('warning') }}
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>

</html>
