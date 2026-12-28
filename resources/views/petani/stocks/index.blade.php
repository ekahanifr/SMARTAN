@extends('layouts.app')

@section('title', 'Stok Panen Saya')

@section('content')
    <div class="space-y-6">

        {{-- Error validasi --}}
        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-xs font-medium">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Profil belum lengkap --}}
        @if (! $farmer)
            <x-empty-state
                icon="⚠️"
                title="Profil petani belum lengkap"
                description="Hubungi admin untuk melengkapi profilmu."
            />
        @else

            {{-- Statistik --}}
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Stok Aktif</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600">
                        {{ $stocks->where('status', 'available')->count() }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Tersedia (kg)</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">
                        {{ number_format($stocks->where('status', 'available')->sum('available_qty_kg'), 1, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Toggle form tambah stok --}}
            <div>
                <button
                    type="button"
                    id="btn-toggle-form"
                    onclick="toggleStockForm()"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-bold py-3 rounded-2xl text-sm transition shadow-sm flex items-center justify-center gap-2"
                >
                    <span id="btn-toggle-label">＋ Tambah Stok Baru</span>
                </button>

                <div id="form-tambah-stok"
                     class="{{ $errors->any() ? '' : 'hidden' }} mt-3 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h2 class="text-base font-extrabold text-slate-900 mb-1">Tambah Stok Panen Baru</h2>
                    <p class="text-xs text-slate-500 mb-5">Input hasil panen agar dapat dilihat dan dipesan pengepul.</p>

                    <form
                        action="{{ route('petani.stocks.store') }}"
                        method="POST"
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4"
                    >
                        @csrf

                        {{-- Komoditas --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Komoditas</label>
                            <select
                                name="commodity_id"
                                required
                                class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                                @foreach ($commodities as $c)
                                    <option value="{{ $c->id }}" {{ old('commodity_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->name }}
                                        @if ($c->shrinkage_tolerance_pct)
                                            (Toleransi susut {{ $c->shrinkage_tolerance_pct }}%)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Total qty --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Total Qty (kg)</label>
                            <input
                                type="number"
                                name="total_qty_kg"
                                value="{{ old('total_qty_kg') }}"
                                step="0.1"
                                min="0.1"
                                placeholder="Contoh: 500"
                                required
                                class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                        </div>

                        {{-- Tanggal tanam --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Tanam</label>
                            <input
                                type="date"
                                name="planting_date"
                                id="planting_date"
                                value="{{ old('planting_date') }}"
                                required
                                class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                        </div>

                        {{-- Tanggal panen (harus ≥ tanggal tanam) --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Panen</label>
                            <input
                                type="date"
                                name="harvest_date"
                                id="harvest_date"
                                value="{{ old('harvest_date') }}"
                                required
                                class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                            <p class="text-xs text-slate-400 mt-1">Harus sama atau setelah tanggal tanam.</p>
                        </div>

                        {{-- Harga per kg --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Harga per Kg (Rp)</label>
                            <input
                                type="number"
                                name="price_per_kg"
                                value="{{ old('price_per_kg') }}"
                                min="100"
                                placeholder="Contoh: 12000"
                                required
                                class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                        </div>

                        <div class="sm:col-span-2 space-y-2">
                            <button
                                type="submit"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl text-sm transition shadow-sm active:scale-[0.99]"
                            >
                                Kirim Pengajuan
                            </button>
                            <p class="text-center text-xs text-slate-400">
                                Stok akan aktif setelah disetujui Admin
                            </p>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Daftar stok --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-extrabold text-slate-900 mb-4">Daftar Stok Panen Saya</h2>

                @if ($stocks->isEmpty())
                    <x-empty-state
                        icon="🌱"
                        title="Belum ada stok panen"
                        description="Ketuk tombol di atas untuk mulai jual hasil panenmu!"
                    />
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($stocks as $stock)
                            @php
                                $isActive = $stock->status === 'available';
                                $grade    = $stock->grade ?? null;
                                $gradeColor = match($grade) {
                                    'A' => 'bg-emerald-100 text-emerald-800',
                                    'B' => 'bg-blue-100 text-blue-800',
                                    'C' => 'bg-amber-100 text-amber-800',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                $modalId = 'toggle-modal-' . $stock->id;
                                $toggleLabel = $isActive ? 'Non-aktifkan' : 'Aktifkan';
                                $toggleMsg   = $isActive
                                    ? 'Stok ini tidak akan muncul di katalog pengepul. Lanjutkan?'
                                    : 'Stok ini akan kembali muncul di katalog pengepul. Lanjutkan?';
                            @endphp

                            <div class="border border-slate-200 rounded-2xl p-5 bg-slate-50 flex flex-col justify-between space-y-4">
                                <div class="space-y-2">
                                    {{-- Header: nama komoditas + badge grade --}}
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="font-bold text-base text-slate-900 leading-tight">
                                            {{ $stock->commodity->name ?? '—' }}
                                        </span>
                                        <div class="flex flex-col items-end gap-1">
                                            @if ($grade)
                                                <span class="text-[11px] px-2 py-0.5 rounded-full font-extrabold {{ $gradeColor }}">
                                                    Grade {{ $grade }}
                                                </span>
                                            @endif
                                            <span class="text-[11px] px-2 py-0.5 rounded-full font-extrabold
                                                {{ $isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $isActive ? 'AKTIF' : 'NON-AKTIF' }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Status approval --}}
                                    <x-status-badge :status="$stock->approval_status" />

                                    {{-- Detail --}}
                                    <div class="text-xs text-slate-600 space-y-0.5 pt-1">
                                        <p>
                                            Tersisa:
                                            <span class="font-extrabold text-emerald-700">
                                                {{ number_format($stock->available_qty_kg ?? $stock->total_qty_kg, 1, ',', '.') }} kg
                                            </span>
                                        </p>
                                        <p>
                                            Harga:
                                            <span class="font-semibold text-slate-900">
                                                Rp {{ number_format($stock->priceTiers->first()?->price_per_kg ?? 0, 0, ',', '.') }}/kg
                                            </span>
                                        </p>
                                        <p>Panen: {{ $stock->harvest_date ? \Carbon\Carbon::parse($stock->harvest_date)->format('d M Y') : '—' }}</p>
                                    </div>

                                    {{-- Catatan admin jika ditolak --}}
                                    @if ($stock->approval_status === 'rejected' && $stock->admin_notes)
                                        <div class="mt-1 p-2.5 bg-red-50 border border-red-200 rounded-xl text-xs text-red-700">
                                            <span class="font-bold">Catatan Admin:</span> {{ $stock->admin_notes }}
                                        </div>
                                    @endif
                                </div>

                                {{-- Tombol toggle dengan confirm modal --}}
                                <button
                                    type="button"
                                    data-modal-open="{{ $modalId }}"
                                    class="w-full bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold py-2 rounded-xl text-xs transition"
                                >
                                    {{ $toggleLabel }}
                                </button>

                                <x-confirm-modal
                                    :id="$modalId"
                                    :title="$toggleLabel . ' Stok?'"
                                    :message="$toggleMsg"
                                    confirmLabel="{{ $toggleLabel }}"
                                    :confirmClass="$isActive ? 'bg-slate-700 text-white' : 'bg-emerald-600 text-white'"
                                >
                                    <form action="{{ route('petani.stocks.toggle', $stock) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                    </form>
                                </x-confirm-modal>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        @endif {{-- end $farmer check --}}
    </div>

    <script>
        // Toggle form tambah stok
        function toggleStockForm() {
            var form  = document.getElementById('form-tambah-stok');
            var label = document.getElementById('btn-toggle-label');
            var hidden = form.classList.toggle('hidden');
            label.textContent = hidden ? '＋ Tambah Stok Baru' : '✕ Tutup Form';
        }

        // Tanggal panen harus ≥ tanggal tanam
        (function () {
            var planting = document.getElementById('planting_date');
            var harvest  = document.getElementById('harvest_date');
            if (!planting || !harvest) return;

            function syncMin() {
                if (planting.value) {
                    harvest.min = planting.value;
                    if (harvest.value && harvest.value < planting.value) {
                        harvest.value = planting.value;
                    }
                }
            }

            planting.addEventListener('change', syncMin);
            syncMin();
        })();
    </script>
@endsection
