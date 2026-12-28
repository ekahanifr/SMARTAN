@props(['status'])

@php
    $map = [
        // Order / Shipment statuses
        'PENDING'           => ['label' => '⏳ Menunggu Konfirmasi Petani', 'color' => 'bg-yellow-100 text-yellow-800'],
        'CONFIRMED'         => ['label' => '✅ Diterima Petani',            'color' => 'bg-green-100 text-green-800'],
        'REQUESTED_PICKUP'  => ['label' => '📦 Siap Dijemput Kurir',        'color' => 'bg-sky-100 text-sky-800'],
        'ASSIGNED'          => ['label' => '🚗 Kurir Sudah Ditugaskan',     'color' => 'bg-blue-100 text-blue-800'],
        'ON_THE_WAY_PICKUP' => ['label' => '🛣️ Kurir Menuju Kebun',         'color' => 'bg-blue-200 text-blue-900'],
        'LOADED'            => ['label' => '📥 Barang Sudah Dimuat',        'color' => 'bg-indigo-100 text-indigo-800'],
        'IN_TRANSIT'        => ['label' => '🚚 Dalam Perjalanan',           'color' => 'bg-indigo-200 text-indigo-900'],
        'ARRIVED'           => ['label' => '🏁 Sudah Sampai',               'color' => 'bg-purple-100 text-purple-800'],
        'COMPLETED'         => ['label' => '✓ Selesai',                     'color' => 'bg-emerald-100 text-emerald-800'],
        'CANCELLED'         => ['label' => '✗ Dibatalkan',                  'color' => 'bg-slate-100 text-slate-600'],
        'DISPUTED'          => ['label' => '⚠️ Ada Masalah',                'color' => 'bg-red-100 text-red-800'],
        'REFUNDED'          => ['label' => '💰 Dana Sudah Dikembalikan',    'color' => 'bg-teal-100 text-teal-800'],

        // Account / verification statuses
        'pending'           => ['label' => '🕐 Menunggu Persetujuan Admin', 'color' => 'bg-yellow-100 text-yellow-800'],
        'approved'          => ['label' => '✅ Disetujui Admin',            'color' => 'bg-green-100 text-green-800'],
        'rejected'          => ['label' => '✗ Ditolak Admin',               'color' => 'bg-red-100 text-red-800'],

        // Vehicle / accommodation statuses
        'verified'          => ['label' => '✅ Layak Jalan',                'color' => 'bg-green-100 text-green-800'],
        'maintenance'       => ['label' => '🔧 Dalam Perbaikan',            'color' => 'bg-orange-100 text-orange-800'],

        // QC / bag condition statuses
        'GOOD'              => ['label' => '👍 Bagus',                      'color' => 'bg-emerald-100 text-emerald-700'],
        'DAMAGED'           => ['label' => '⚠️ Rusak',                      'color' => 'bg-orange-100 text-orange-800'],
        'REJECTED'          => ['label' => '✗ Ditolak',                     'color' => 'bg-red-100 text-red-800'],
    ];

    $entry = $map[$status] ?? ['label' => $status, 'color' => 'bg-gray-100 text-gray-600'];
@endphp

<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $entry['color'] }}">
    {{ $entry['label'] }}
</span>
