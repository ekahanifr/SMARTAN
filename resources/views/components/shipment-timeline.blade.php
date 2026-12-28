@props(['logs' => null, 'currentStatus'])

@php
    $statusOrder = [
        'REQUESTED_PICKUP',
        'ASSIGNED',
        'ON_THE_WAY_PICKUP',
        'LOADED',
        'IN_TRANSIT',
        'ARRIVED',
        'COMPLETED',
        'DISPUTED',
    ];

    $labelMap = [
        'REQUESTED_PICKUP'  => '📦 Siap Dijemput Kurir',
        'ASSIGNED'          => '🚗 Kurir Sudah Ditugaskan',
        'ON_THE_WAY_PICKUP' => '🛣️ Kurir Menuju Kebun',
        'LOADED'            => '📥 Barang Sudah Dimuat',
        'IN_TRANSIT'        => '🚚 Dalam Perjalanan',
        'ARRIVED'           => '🏁 Sudah Sampai',
        'COMPLETED'         => '✓ Selesai',
        'DISPUTED'          => '⚠️ Ada Masalah',
    ];

    // Index of the current status in the ordered list (-1 if not found)
    $currentIndex = array_search($currentStatus, $statusOrder);

    // Build a lookup: status_to => first matching log
    $logByStatus = [];
    if (!empty($logs)) {
        foreach ($logs as $log) {
            if (!isset($logByStatus[$log->status_to])) {
                $logByStatus[$log->status_to] = $log;
            }
        }
    }

    // For COMPLETED/DISPUTED we collapse them into one slot at the end.
    // We render the full $statusOrder but skip whichever terminal status
    // isn't relevant (the one that wasn't reached).
    $terminalReached = in_array($currentStatus, ['COMPLETED', 'DISPUTED'])
        ? $currentStatus
        : null;

    // Build the display list: everything up to ARRIVED, then whichever terminal
    $displayStatuses = [];
    foreach ($statusOrder as $s) {
        if ($s === 'COMPLETED' || $s === 'DISPUTED') {
            // Only add the terminal that was actually reached (or one placeholder)
            if ($s === 'COMPLETED' && $terminalReached !== 'DISPUTED') {
                $displayStatuses[] = $s;
            } elseif ($s === 'DISPUTED' && $terminalReached === 'DISPUTED') {
                $displayStatuses[] = $s;
            }
        } else {
            $displayStatuses[] = $s;
        }
    }
@endphp

@if (empty($logs) || $logs->isEmpty())
    <p class="text-sm text-slate-500 italic">Riwayat pengiriman belum tersedia.</p>
@else
    <ol class="relative border-l border-slate-200 ml-3">
        @foreach ($displayStatuses as $index => $status)
            @php
                $stepIndex   = array_search($status, $statusOrder);
                $isCurrent   = $status === $currentStatus;
                $isPast      = $currentIndex !== false && $stepIndex < $currentIndex;
                $isFilled    = $isCurrent || $isPast;
                $log         = $logByStatus[$status] ?? null;
                $label       = $labelMap[$status] ?? $status;
                $isLast      = $index === array_key_last($displayStatuses);
            @endphp

            <li class="{{ $isLast ? 'ml-6' : 'mb-6 ml-6' }}">
                {{-- Dot --}}
                <span class="absolute flex items-center justify-center w-4 h-4 rounded-full -left-2 ring-2 ring-white
                    {{ $isFilled ? 'bg-emerald-500' : 'bg-slate-200' }}">
                </span>

                {{-- Label --}}
                <p class="text-sm font-semibold {{ $isCurrent ? 'text-emerald-700' : ($isPast ? 'text-slate-700' : 'text-slate-400') }}">
                    {{ $label }}
                </p>

                {{-- Timestamp --}}
                @if ($log)
                    <time class="text-xs text-slate-500">
                        {{ \Carbon\Carbon::parse($log->created_at)->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}
                    </time>

                    {{-- Notes --}}
                    @if (!empty($log->notes))
                        <p class="mt-0.5 text-xs text-slate-500">{{ $log->notes }}</p>
                    @endif
                @endif
            </li>
        @endforeach
    </ol>
@endif
