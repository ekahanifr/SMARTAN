@extends('layouts.app')

@section('title', 'Pesanan Masuk')

@section('content')
    @php
        $active  = $orders->whereIn('status', ['PENDING', 'CONFIRMED']);
        $history = $orders->whereNotIn('status', ['PENDING', 'CONFIRMED']);
    @endphp

    <div class="space-y-10">

        {{-- ─── Section: Pesanan Baru ─────────────────────────────────────── --}}
        <section>
            <h2 class="text-lg font-extrabold text-slate-900 mb-4">Pesanan Baru</h2>

            @if ($active->isEmpty())
                <x-empty-state
                    icon="📋"
                    title="Belum ada pesanan masuk"
                    description="Pesanan dari pembeli akan muncul di sini."
                />
            @else
                <div class="space-y-5">
                    @foreach ($active as $order)
                        @php
                            $firstItem  = $order->items->first();
                            $commodity  = $firstItem?->harvestStock?->commodity?->name ?? 'Komoditas';
                            $qtyKg      = $firstItem?->qty_kg ?? 0;
                            $buyerName  = $order->buyer?->name ?? '-';
                            $storeName  = $order->buyer?->buyerProfile?->store_name ?? null;
                        @endphp

                        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">

                            {{-- Card header --}}
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $buyerName }}
                                        @if ($storeName)
                                            <span class="font-normal text-slate-500">· {{ $storeName }}</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-slate-600 mt-0.5">
                                        {{ $commodity }} —
                                        <span class="font-semibold text-emerald-700">{{ number_format($qtyKg, 0, ',', '.') }} kg</span>
                                    </p>
                                </div>
                                <div class="flex flex-col items-start sm:items-end gap-1">
                                    <x-status-badge :status="$order->status" />
                                    <p class="text-sm font-extrabold text-emerald-700">
                                        Rp {{ number_format($order->total_amount ?? 0, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>

                            {{-- ── PENDING: Terima / Tolak ── --}}
                            @if ($order->status === 'PENDING')
                                <div class="flex flex-wrap gap-3 pt-1">

                                    {{-- Tombol Terima --}}
                                    <button
                                        type="button"
                                        data-modal-open="modal-accept-{{ $order->id }}"
                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition shadow-sm"
                                    >
                                        ✅ Terima
                                    </button>

                                    <x-confirm-modal
                                        id="modal-accept-{{ $order->id }}"
                                        title="Terima Order?"
                                        message="Kamu setuju kirim {{ $commodity }} {{ number_format($qtyKg, 0, ',', '.') }} kg ke {{ $buyerName }}?"
                                        confirmLabel="Ya, Terima"
                                        confirmClass="bg-emerald-600 text-white"
                                    >
                                        <form action="{{ route('petani.orders.respond', $order) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="accept">
                                        </form>
                                    </x-confirm-modal>

                                    {{-- Tombol Tolak --}}
                                    <button
                                        type="button"
                                        data-modal-open="modal-reject-{{ $order->id }}"
                                        class="bg-red-50 hover:bg-red-100 text-red-700 font-bold px-5 py-2.5 rounded-xl text-sm transition"
                                    >
                                        ✗ Tolak
                                    </button>

                                    <x-confirm-modal
                                        id="modal-reject-{{ $order->id }}"
                                        title="Tolak Order?"
                                        message="Stok kamu akan dikembalikan dan uang pembeli dikembalikan otomatis."
                                        confirmLabel="Ya, Tolak"
                                        confirmClass="bg-red-600 text-white"
                                    >
                                        <form action="{{ route('petani.orders.respond', $order) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                        </form>
                                    </x-confirm-modal>

                                </div>

                            {{-- ── CONFIRMED: Form Bagging ── --}}
                            @elseif ($order->status === 'CONFIRMED')
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                                    <p class="text-sm font-bold text-slate-800">Siapkan Barang untuk Pengiriman</p>

                                    <div id="bag-inputs-{{ $order->id }}" class="space-y-2">
                                        <div class="flex gap-2 items-center">
                                            <input
                                                type="number"
                                                step="0.1"
                                                min="0.1"
                                                name="bags[]"
                                                form="pickup-form-{{ $order->id }}"
                                                value="{{ $order->items->sum('qty_kg') }}"
                                                placeholder="Berat Karung 1 (kg)"
                                                required
                                                class="border border-slate-300 rounded-xl px-3.5 py-2 text-sm w-full focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        onclick="addBagInput('{{ $order->id }}')"
                                        class="text-sm font-semibold text-blue-600 hover:underline"
                                    >
                                        + Tambah Karung
                                    </button>

                                    {{-- Tombol Minta Penjemputan --}}
                                    <div class="pt-1">
                                        <button
                                            type="button"
                                            data-modal-open="modal-pickup-{{ $order->id }}"
                                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-sm transition shadow-sm"
                                        >
                                            📦 Minta Penjemputan Kurir
                                        </button>
                                    </div>

                                    <x-confirm-modal
                                        id="modal-pickup-{{ $order->id }}"
                                        title="Kirim Permintaan Penjemputan?"
                                        message="Pastikan semua karung sudah disiapkan. Kurir akan menjemput setelah permintaan dikirim."
                                        confirmLabel="Ya, Kirim"
                                        confirmClass="bg-blue-600 text-white"
                                    >
                                        <form
                                            id="pickup-form-{{ $order->id }}"
                                            action="{{ route('petani.orders.pickup', $order) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            {{-- Bag inputs disalin ke sini via JS sebelum submit --}}
                                        </form>
                                    </x-confirm-modal>
                                </div>
                            @endif

                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- ─── Section: Riwayat Pesanan ──────────────────────────────────── --}}
        <section>
            <h2 class="text-lg font-extrabold text-slate-900 mb-4">Riwayat Pesanan</h2>

            @if ($history->isEmpty())
                <p class="text-sm text-slate-500">Belum ada riwayat pesanan.</p>
            @else
                <div class="space-y-3">
                    @foreach ($history as $order)
                        @php
                            $firstItem = $order->items->first();
                            $commodity = $firstItem?->harvestStock?->commodity?->name ?? 'Komoditas';
                            $qtyKg     = $firstItem?->qty_kg ?? 0;
                        @endphp
                        <div class="bg-white border border-slate-200 rounded-xl px-5 py-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-900 text-sm">{{ $commodity }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ number_format($qtyKg, 0, ',', '.') }} kg ·
                                    Rp {{ number_format($order->total_amount ?? 0, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-status-badge :status="$order->status" />
                                <span class="text-xs text-slate-400">
                                    {{ $order->created_at->translatedFormat('d M Y') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

    </div>

    {{-- ─── JavaScript: Tambah / Hapus Input Karung + Sync ke Form ──────── --}}
    @push('scripts')
    <script>
        function addBagInput(orderId) {
            const container = document.getElementById('bag-inputs-' + orderId);
            const count = container.children.length + 1;
            const row = document.createElement('div');
            row.className = 'flex gap-2 items-center';
            row.innerHTML = `
                <input
                    type="number"
                    step="0.1"
                    min="0.1"
                    name="bags[]"
                    data-bag-input="${orderId}"
                    placeholder="Berat Karung ${count} (kg)"
                    required
                    class="border border-slate-300 rounded-xl px-3.5 py-2 text-sm w-full focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                <button
                    type="button"
                    onclick="this.parentElement.remove()"
                    class="px-3 py-2 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 rounded-xl transition flex-shrink-0"
                >
                    Hapus
                </button>
            `;
            container.appendChild(row);
        }

        // Before the pickup confirm modal submits its form, copy bag weights into it.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-modal-confirm]').forEach(function (confirmBtn) {
                const modalId = confirmBtn.getAttribute('data-modal-confirm');
                if (!modalId.startsWith('modal-pickup-')) return;

                const orderId = modalId.replace('modal-pickup-', '');

                confirmBtn.addEventListener('click', function () {
                    const modal   = document.getElementById(modalId);
                    const form    = modal ? modal.querySelector('form') : null;
                    if (!form) return;

                    // Remove any previously copied inputs to avoid duplicates.
                    form.querySelectorAll('[data-copied-bag]').forEach(function (el) { el.remove(); });

                    // Copy current bag values from the visible inputs.
                    const sourceInputs = document.querySelectorAll(
                        '#bag-inputs-' + orderId + ' input[type="number"]'
                    );
                    sourceInputs.forEach(function (src) {
                        const hidden = document.createElement('input');
                        hidden.type  = 'hidden';
                        hidden.name  = 'bags[]';
                        hidden.value = src.value;
                        hidden.setAttribute('data-copied-bag', '1');
                        form.appendChild(hidden);
                    });
                }, true); // capture phase so this runs before confirm-modal's own listener
            });
        });
    </script>
    @endpush

@endsection
