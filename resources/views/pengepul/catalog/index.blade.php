@extends('layouts.app')

@section('title', 'Katalog Stok Panen')

@section('content')
    <div class="space-y-6">

        {{-- ═══ Header & Filter ═══ --}}
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <h1 class="text-xl font-extrabold text-slate-900 mb-1">Katalog Stok Panen</h1>
            <p class="text-xs text-slate-500 mb-5">
                Stok panen dari petani terverifikasi yang sudah disetujui Admin.
                Klik <strong>🛒 Pesan</strong> untuk membuka form pemesanan lengkap.
            </p>

            <form method="GET" action="{{ route('pengepul.catalog.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cari Komoditas / Petani</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cth: Tomat / Budi…"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Filter Komoditas</label>
                    <select name="commodity_id"
                            class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Semua Komoditas --</option>
                        @foreach ($commodities as $commodity)
                            <option value="{{ $commodity->id }}"
                                {{ request('commodity_id') == $commodity->id ? 'selected' : '' }}>
                                {{ $commodity->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 bg-amber-600 hover:bg-amber-700 text-white font-bold py-2 px-4 rounded-xl text-xs transition shadow-sm">
                        Filter
                    </button>
                    <a href="{{ route('pengepul.catalog.index') }}"
                       class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2 px-3 rounded-xl text-xs transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- ═══ Grid Kartu ═══ --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($stocks as $stock)
                @php
                    $stockId     = $stock->id;
                    $firstTier   = $stock->priceTiers->sortBy('min_qty_kg')->first();
                    $pricePerKg  = $firstTier?->price_per_kg ?? 0;
                    $farmerName  = $stock->farmer->name ?? 'Petani';
                    $farmName    = $stock->farmer->farmerProfile->farm_name ?? 'Kebun Petani';
                    $farmAddress = $stock->farmer->farmerProfile->address ?? ($stock->location ?? 'Lokasi Kebun');
                    $grade       = strtoupper($stock->grade ?? 'A');
                    $gradeBadge  = match ($grade) {
                        'A'     => 'bg-emerald-100 text-emerald-800',
                        'B'     => 'bg-blue-100 text-blue-800',
                        'C'     => 'bg-amber-100 text-amber-800',
                        default => 'bg-slate-100 text-slate-700',
                    };
                    $isApproved  = $stock->approval_status === 'approved';
                    $modalId     = 'confirm-' . $stockId;
                    $formId      = 'form-' . $stockId;
                    $checkoutId  = 'checkout-' . $stockId;
                @endphp

                {{-- Kartu --}}
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm flex flex-col hover:shadow-md transition overflow-hidden">

                    {{-- Info atas --}}
                    <div class="p-5 space-y-3 flex-1">
                        {{-- Nama + grade --}}
                        <div class="flex justify-between items-start gap-2">
                            <span class="font-extrabold text-base text-slate-900 leading-tight">
                                {{ $stock->commodity->name ?? '—' }}
                            </span>
                            <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider shrink-0 {{ $gradeBadge }}">
                                Grade {{ $grade }}
                            </span>
                        </div>

                        {{-- Detail petani --}}
                        <div class="bg-slate-50 rounded-xl p-3 space-y-1 border border-slate-100 text-xs">
                            <p class="text-slate-600">Petani: <span class="font-bold text-slate-900">{{ $farmerName }}</span></p>
                            <p class="text-slate-600">Kebun: <span class="font-medium text-slate-800">{{ $farmName }} ({{ $farmAddress }})</span></p>
                            <p class="text-slate-600">Est. Panen:
                                <span class="font-medium text-slate-800">
                                    {{ $stock->harvest_date ? \Carbon\Carbon::parse($stock->harvest_date)->format('d M Y') : '—' }}
                                </span>
                            </p>
                        </div>

                        {{-- Stok & harga --}}
                        <div class="flex justify-between items-end">
                            <div>
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Tersisa</p>
                                <p class="text-sm font-black text-emerald-700">
                                    {{ number_format($stock->available_qty_kg, 1, ',', '.') }} kg
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Harga</p>
                                <p class="text-sm font-black text-slate-900">
                                    Rp {{ number_format($pricePerKg, 0, ',', '.') }} / kg
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol / label --}}
                    <div class="px-5 pb-5">
                        @if ($isApproved)
                            <button type="button"
                                    onclick="toggleCheckout('{{ $stockId }}')"
                                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs transition shadow-sm">
                                🛒 Pesan
                            </button>
                        @else
                            <span class="block w-full text-center bg-slate-100 text-slate-500 font-semibold py-2.5 rounded-xl text-xs cursor-not-allowed">
                                Tidak tersedia saat ini
                            </span>
                        @endif
                    </div>

                    {{-- ═══ Panel Checkout (tersembunyi) ═══ --}}
                    @if ($isApproved)
                        <div id="{{ $checkoutId }}"
                             class="hidden border-t border-slate-200 bg-slate-50 p-5 space-y-4">

                            <p class="text-xs font-extrabold text-slate-700 uppercase tracking-wide">Form Pemesanan</p>

                            {{-- Langkah 1 – Qty & Region & Ongkir --}}
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (kg)</label>
                                    <input type="number" step="0.1" min="0.1"
                                           max="{{ $stock->available_qty_kg }}"
                                           id="qty-{{ $stockId }}"
                                           value="1"
                                           placeholder="0.0"
                                           oninput="recalc('{{ $stockId }}', {{ (float) $pricePerKg }})"
                                           class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kota Tujuan</label>
                                    <select id="region-{{ $stockId }}"
                                            onchange="recalc('{{ $stockId }}', {{ (float) $pricePerKg }})"
                                            class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        <option value="">-- Pilih Kota --</option>
                                        @foreach ($regions as $region)
                                            <option value="{{ $region->id }}">
                                                {{ $region->label ?? $region->city . ', ' . $region->province }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <button type="button"
                                    onclick="hitungOngkir('{{ $stockId }}', {{ (float) $pricePerKg }})"
                                    class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2 rounded-xl text-xs transition">
                                Hitung Ongkir
                            </button>

                            {{-- Estimasi ongkir --}}
                            <div id="ongkir-info-{{ $stockId }}"
                                 class="hidden bg-blue-50 border border-blue-200 rounded-xl px-3 py-2 text-xs text-blue-800 font-semibold">
                            </div>

                            {{-- Langkah 2 – Data pembeli --}}
                            <div class="space-y-3 pt-1">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Toko / Usaha</label>
                                    <input type="text" id="store-{{ $stockId }}"
                                           placeholder="Toko Sayur Berkah"
                                           class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Pengiriman</label>
                                    <textarea id="address-{{ $stockId }}" rows="2"
                                              placeholder="Jalan, No, RT/RW, patokan lokasi…"
                                              class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">{{ auth()->user()->address ?? '' }}</textarea>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">No HP</label>
                                        <input type="text" id="phone-{{ $stockId }}"
                                               value="{{ auth()->user()->phone ?? '' }}"
                                               placeholder="08xxxxxxxxxx"
                                               class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                                        <input type="email" id="email-{{ $stockId }}"
                                               value="{{ auth()->user()->email ?? '' }}"
                                               class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (opsional)</label>
                                    <input type="text" id="notes-{{ $stockId }}"
                                           placeholder="Harap dikemas rapi…"
                                           class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                </div>
                            </div>

                            {{-- Ringkasan biaya --}}
                            <div class="bg-white border border-slate-200 rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="flex justify-between text-slate-600">
                                    <span>Subtotal Barang</span>
                                    <span id="subtotal-{{ $stockId }}" class="font-semibold text-slate-900">Rp 0</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>Ongkos Kirim</span>
                                    <span id="shipping-{{ $stockId }}" class="font-semibold text-slate-900">Rp 0</span>
                                </div>
                                <div class="flex justify-between border-t border-slate-200 pt-1.5 text-sm font-black text-slate-900">
                                    <span>Total Pembayaran</span>
                                    <span id="total-{{ $stockId }}" class="text-emerald-700">Rp 0</span>
                                </div>
                            </div>

                            {{-- Tombol lanjutkan --}}
                            <div class="flex gap-3 pt-1">
                                <button type="button" onclick="toggleCheckout('{{ $stockId }}')"
                                        class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2.5 rounded-xl text-xs transition">
                                    Batal
                                </button>
                                <button type="button"
                                        onclick="bukaKonfirmasi('{{ $stockId }}', {{ (float) $pricePerKg }}, @js($stock->commodity->name ?? '—'), @js($farmerName))"
                                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs transition shadow-sm">
                                    Lanjutkan Pesanan →
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ═══ Confirm Modal ═══ --}}
                @if ($isApproved)
                    <x-confirm-modal
                        :id="$modalId"
                        title="Konfirmasi Pesanan"
                        message="placeholder"
                        confirmLabel="✅ Bayar & Konfirmasi"
                        cancelLabel="Kembali"
                        confirmClass="bg-emerald-600 text-white"
                    >
                        {{-- Form POST tersembunyi; field-field diisi via JS sebelum submit --}}
                        <form id="{{ $formId }}"
                              method="POST"
                              action="{{ route('pengepul.catalog.order', $stock) }}">
                            @csrf
                            <input type="hidden" name="qty_kg"           id="f-qty-{{ $stockId }}">
                            <input type="hidden" name="region_id"         id="f-region-{{ $stockId }}">
                            <input type="hidden" name="store_name"        id="f-store-{{ $stockId }}">
                            <input type="hidden" name="delivery_address"  id="f-address-{{ $stockId }}">
                            <input type="hidden" name="buyer_phone"       id="f-phone-{{ $stockId }}">
                            <input type="hidden" name="buyer_email"       id="f-email-{{ $stockId }}">
                            <input type="hidden" name="notes"             id="f-notes-{{ $stockId }}">
                        </form>
                    </x-confirm-modal>

                    {{-- Patch pesan modal per stok (teks diisi JS setelah modal terbuka) --}}
                    <div id="modal-body-{{ $stockId }}" class="hidden"></div>
                @endif

            @empty
                <div class="col-span-full">
                    <x-empty-state
                        icon="🛒"
                        title="Katalog kosong"
                        description="Belum ada stok panen yang tersedia saat ini."
                    />
                </div>
            @endforelse
        </div>

    </div>
@endsection

@push('scripts')
<script>
// ─── State per stok ─────────────────────────────────────────────────────────
const _shipping = {}; // { stockId: cost }

// ─── Toggle panel checkout ───────────────────────────────────────────────────
function toggleCheckout(id) {
    const panel = document.getElementById('checkout-' + id);
    if (!panel) return;
    panel.classList.toggle('hidden');
}

// ─── Hitung ulang subtotal + total setiap input berubah ──────────────────────
function recalc(id, price) {
    const qty      = parseFloat(document.getElementById('qty-' + id)?.value) || 0;
    const ship     = _shipping[id] || 0;
    const subtotal = qty * price;

    document.getElementById('subtotal-' + id).textContent = formatRp(subtotal);
    document.getElementById('shipping-' + id).textContent = formatRp(ship);
    document.getElementById('total-'    + id).textContent = formatRp(subtotal + ship);
}

// ─── Hitung ongkir via fetch ─────────────────────────────────────────────────
async function hitungOngkir(id, price) {
    const regionEl = document.getElementById('region-' + id);
    const qtyEl    = document.getElementById('qty-'    + id);
    const infoEl   = document.getElementById('ongkir-info-' + id);

    const regionId = regionEl?.value;
    const qty      = parseFloat(qtyEl?.value) || 1;

    if (!regionId) {
        alert('Pilih kota tujuan terlebih dahulu.');
        return;
    }

    infoEl.textContent = 'Menghitung…';
    infoEl.classList.remove('hidden');

    try {
        const res = await fetch(@json(route('pengepul.shipping.estimate')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-CSRF-TOKEN': @json(csrf_token()),
            },
            body: JSON.stringify({ region_id: regionId, qty_kg: qty }),
        });

        const data = await res.json();
        const cost   = Number(data.shipping_cost ?? data.cost ?? 0);
        const label  = data.service
            ? `${data.courier ?? 'JNE'} ${data.service}`
            : (data.is_fallback ? 'estimasi lokal' : 'JNE REG');

        _shipping[id] = cost;
        infoEl.textContent = `Ongkir estimasi: ${formatRp(cost)} (${label})`;
    } catch (e) {
        const fallback = Math.ceil(qty) * 2000;
        _shipping[id]  = fallback;
        infoEl.textContent = `Ongkir estimasi: ${formatRp(fallback)} (estimasi lokal)`;
    }

    recalc(id, price);
}

// ─── Buka confirm modal & isi ringkasan ─────────────────────────────────────
function bukaKonfirmasi(id, price, namaKomoditas, namaPetani) {
    // Validasi field wajib
    const store   = document.getElementById('store-'   + id)?.value?.trim();
    const address = document.getElementById('address-' + id)?.value?.trim();
    const phone   = document.getElementById('phone-'   + id)?.value?.trim();
    const email   = document.getElementById('email-'   + id)?.value?.trim();
    const qty     = parseFloat(document.getElementById('qty-' + id)?.value) || 0;
    const region  = document.getElementById('region-'  + id)?.value;

    if (!qty || qty <= 0) { alert('Masukkan jumlah pesanan (kg).'); return; }
    if (!region)          { alert('Pilih kota tujuan.'); return; }
    if (!store)           { alert('Isi nama toko / usaha.'); return; }
    if (!address)         { alert('Isi alamat pengiriman.'); return; }
    if (!phone)           { alert('Isi nomor HP.'); return; }
    if (!email)           { alert('Isi alamat email.'); return; }

    // Salin nilai ke form tersembunyi
    document.getElementById('f-qty-'     + id).value = qty;
    document.getElementById('f-region-'  + id).value = region;
    document.getElementById('f-store-'   + id).value = store;
    document.getElementById('f-address-' + id).value = address;
    document.getElementById('f-phone-'   + id).value = phone;
    document.getElementById('f-email-'   + id).value = email;
    document.getElementById('f-notes-'   + id).value = document.getElementById('notes-' + id)?.value ?? '';

    const ship     = _shipping[id] || 0;
    const subtotal = qty * price;
    const total    = subtotal + ship;

    // Tulis ringkasan ke dalam paragraf di dalam modal
    const modalEl  = document.getElementById('confirm-' + id);
    if (modalEl) {
        const msgEl = modalEl.querySelector('p.text-sm.text-slate-600');
        if (msgEl) {
            msgEl.innerHTML =
                `<span class="block space-y-1 text-xs">` +
                `<span class="block">🌾 <strong>${namaKomoditas}</strong> dari <strong>${namaPetani}</strong></span>` +
                `<span class="block">📦 Qty: <strong>${qty} kg</strong></span>` +
                `<span class="block">💰 Subtotal barang: <strong>${formatRp(subtotal)}</strong></span>` +
                `<span class="block">🚚 Ongkos kirim: <strong>${formatRp(ship)}</strong></span>` +
                `<span class="block text-emerald-700 font-extrabold text-sm mt-1">Total: ${formatRp(total)}</span>` +
                `<span class="block mt-2 text-slate-500 text-[11px]">Dana ini akan diamankan dulu sampai barang kamu terima.</span>` +
                `</span>`;
        }
        modalEl.classList.remove('hidden');
    }
}

// ─── Helper format rupiah ────────────────────────────────────────────────────
function formatRp(num) {
    return 'Rp ' + Math.round(num || 0).toLocaleString('id-ID');
}
</script>
@endpush
