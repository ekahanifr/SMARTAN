@props([
    'id',
    'title',
    'message',
    'confirmLabel' => 'Ya, Lanjutkan',
    'cancelLabel' => 'Batal',
    'confirmClass' => 'bg-emerald-600 text-white',
])

<!-- Modal Overlay -->
<div
    id="{{ $id }}"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
>
    <!-- Backdrop -->
    <div
        class="absolute inset-0 bg-black/50"
        data-modal-close="{{ $id }}"
    ></div>

    <!-- Dialog Box -->
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6 space-y-4">
        <!-- Title -->
        <h2 id="{{ $id }}-title" class="text-base font-extrabold text-slate-900">
            {{ $title }}
        </h2>

        <!-- Message -->
        <p class="text-sm text-slate-600 leading-relaxed">
            {{ $message }}
        </p>

        <!-- Slot: hidden form -->
        <div class="hidden">
            {{ $slot }}
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-3 pt-2">
            <button
                type="button"
                data-modal-close="{{ $id }}"
                class="px-4 py-2 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
            >
                {{ $cancelLabel }}
            </button>
            <button
                type="button"
                data-modal-confirm="{{ $id }}"
                class="{{ $confirmClass }} px-4 py-2 text-sm font-semibold rounded-xl transition hover:opacity-90"
            >
                {{ $confirmLabel }}
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    function initModal(id) {
        var modal = document.getElementById(id);
        if (!modal) return;

        // Open triggers
        document.querySelectorAll('[data-modal-open="' + id + '"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                modal.classList.remove('hidden');
            });
        });

        // Close triggers (backdrop + cancel button)
        modal.querySelectorAll('[data-modal-close="' + id + '"]').forEach(function (el) {
            el.addEventListener('click', function () {
                modal.classList.add('hidden');
            });
        });

        // Close on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
            }
        });

        // Confirm button: submit the first form inside the slot, if any
        var confirmBtn = modal.querySelector('[data-modal-confirm="' + id + '"]');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                var form = modal.querySelector('form');
                if (form) {
                    form.submit();
                } else {
                    modal.classList.add('hidden');
                }
            });
        }
    }

    // Run after DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initModal('{{ $id }}'); });
    } else {
        initModal('{{ $id }}');
    }
})();
</script>
