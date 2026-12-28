@props([
    'icon' => '📭',
    'title',
    'description',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div class="text-center py-12">
    <div class="text-5xl">{{ $icon }}</div>
    <p class="text-lg font-semibold text-slate-700 mt-4">{{ $title }}</p>
    <p class="text-sm text-slate-500 mt-1">{{ $description }}</p>

    @if ($actionLabel && $actionUrl)
        <div class="max-w-xs mx-auto mt-4">
            <a href="{{ $actionUrl }}"
               class="block w-full bg-emerald-600 text-white py-3 px-6 rounded-xl font-semibold text-sm text-center">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
