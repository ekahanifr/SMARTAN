<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SMARTAN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-full bg-gradient-to-br from-emerald-50 via-slate-100 to-emerald-100 flex flex-col items-center justify-center px-4 py-12">

    <div class="w-full max-w-sm mx-auto">

        {{-- Logo & Tagline --}}
        <div class="text-center mb-8">
            <div class="text-5xl mb-3">🌾</div>
            <h1 class="text-3xl font-black text-emerald-700 tracking-tight">SMARTAN</h1>
            <p class="mt-1 text-sm text-slate-500 font-medium">Sistem Distribusi Hasil Panen</p>
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 sm:p-8">

            <h2 class="text-lg font-bold text-slate-800 mb-6">Masuk ke akun Anda</h2>

            {{-- Status Flash --}}
            @if(session('status'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm font-medium">
                    {{ session('status') }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" novalidate>
                @csrf

                {{-- Username --}}
                <div class="mb-5">
                    <label for="username" class="block text-[15px] font-semibold text-slate-700 mb-1.5">
                        Username
                    </label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        required
                        autocomplete="username"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username kamu"
                        class="block w-full px-4 py-3 border rounded-xl text-slate-900 text-sm placeholder-slate-400 shadow-sm transition
                            focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500
                            {{ $errors->has('username') ? 'border-red-400 bg-red-50' : 'border-slate-300 bg-white' }}"
                    >
                    @error('username')
                        <p class="mt-1.5 text-sm text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="mb-5">
                    <label for="password" class="block text-[15px] font-semibold text-slate-700 mb-1.5">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password kamu"
                        class="block w-full px-4 py-3 border rounded-xl text-slate-900 text-sm placeholder-slate-400 shadow-sm transition
                            focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500
                            {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-slate-300 bg-white' }}"
                    >
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Remember Me --}}
                <div class="mb-6">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            class="h-4 w-4 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500"
                        >
                        <span class="text-sm text-slate-700 font-medium">Ingat Saya</span>
                    </label>
                </div>

                {{-- Submit --}}
                <button
                    type="submit"
                    class="w-full min-h-[52px] bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-bold text-base rounded-xl shadow-md transition focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                >
                    Masuk
                </button>
            </form>
        </div>

        {{-- Demo accounts --}}
        <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-3">Akun Demo Cepat</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="fillDemo('admin1','admin 123$')"
                    class="p-2.5 text-left bg-slate-50 hover:bg-purple-50 border border-slate-200 rounded-xl transition text-xs cursor-pointer">
                    <span class="text-base">👑</span>
                    <span class="font-bold text-slate-700 block mt-0.5">Admin</span>
                    <span class="text-slate-400">admin1</span>
                </button>
                <button type="button" onclick="fillDemo('petani1','petani$1')"
                    class="p-2.5 text-left bg-slate-50 hover:bg-emerald-50 border border-slate-200 rounded-xl transition text-xs cursor-pointer">
                    <span class="text-base">🌾</span>
                    <span class="font-bold text-slate-700 block mt-0.5">Petani</span>
                    <span class="text-slate-400">petani1</span>
                </button>
                <button type="button" onclick="fillDemo('distribusi1','distribusi$1')"
                    class="p-2.5 text-left bg-slate-50 hover:bg-blue-50 border border-slate-200 rounded-xl transition text-xs cursor-pointer">
                    <span class="text-base">🚚</span>
                    <span class="font-bold text-slate-700 block mt-0.5">Pengantar</span>
                    <span class="text-slate-400">distribusi1</span>
                </button>
                <button type="button" onclick="fillDemo('pengepul1','pengepul$1')"
                    class="p-2.5 text-left bg-slate-50 hover:bg-amber-50 border border-slate-200 rounded-xl transition text-xs cursor-pointer">
                    <span class="text-base">🏢</span>
                    <span class="font-bold text-slate-700 block mt-0.5">Pengepul</span>
                    <span class="text-slate-400">pengepul1</span>
                </button>
            </div>
        </div>

    </div>

    <script>
        function fillDemo(u, p) {
            document.getElementById('username').value = u;
            document.getElementById('password').value = p;
        }
    </script>
</body>
</html>
