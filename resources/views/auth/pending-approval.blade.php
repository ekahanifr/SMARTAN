<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menunggu Verifikasi — SMARTAN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="h-full bg-slate-50 flex items-center justify-center p-4">

    <div class="w-full max-w-sm bg-white rounded-2xl shadow-lg border border-slate-100 p-8 flex flex-col items-center text-center gap-5">

        <!-- Ikon -->
        <div class="text-7xl leading-none select-none">⏳</div>

        <!-- Judul & keterangan -->
        <div class="space-y-2">
            <h1 class="text-2xl font-bold text-slate-800">Akunmu sedang diverifikasi</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Admin sedang memeriksa akunmu. Proses ini biasanya selesai dalam 1–2 hari kerja. Kamu akan bisa masuk setelah disetujui.
            </p>
        </div>

        <!-- Kotak info -->
        <div class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-left space-y-1.5">
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-500 font-medium">Nama</span>
                <span class="text-slate-800 font-semibold">{{ $user->name }}</span>
            </div>
            <div class="border-t border-slate-200"></div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-500 font-medium">Role</span>
                <span class="uppercase text-slate-800 font-semibold tracking-wide">{{ $user->role }}</span>
            </div>
        </div>

        <!-- Tombol keluar -->
        <form action="{{ route('logout') }}" method="POST" class="w-full">
            @csrf
            <button type="submit"
                class="w-full bg-slate-600 hover:bg-slate-700 active:bg-slate-800 text-white font-semibold py-2.5 rounded-xl transition text-sm shadow-sm">
                Keluar
            </button>
        </form>

    </div>

</body>
</html>
