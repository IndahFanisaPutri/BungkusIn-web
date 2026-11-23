@php
    $toastPesan = session('success')
        ?? session('sukses')
        ?? session('status')
        ?? session('info')
        ?? session('error')
        ?? ($errors->any() ? $errors->first() : null);

    $toastTipe = (session('error') || $errors->any()) ? 'error' : 'success';
@endphp

<div id="global-toast-container"
     aria-live="polite"
     style="position: fixed; top: 18px; left: 50%; z-index: 9999; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 8px; pointer-events: none; width: max-content; max-width: 92vw;">
</div>

<script>
    (function () {
        const container = document.getElementById('global-toast-container');
        if (!container) return;

        window.showToast = function (pesan, tipe = 'success', durasi = 3600) {
            if (!pesan) return;

            const isError   = tipe === 'error';
            const isWarning = tipe === 'warning';

            const toast = document.createElement('div');
            toast.setAttribute('role', isError ? 'alert' : 'status');
            toast.style.cssText = 'pointer-events: auto; transform: translateY(-24px); opacity: 0; transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;';

            let warnaKelas = 'border-emerald-200 bg-emerald-50 text-emerald-900';
            let badgeWarna = 'bg-emerald-600 text-white';
            let ikonSvg    = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>';

            if (isError) {
                warnaKelas = 'border-red-200 bg-red-50 text-red-800';
                badgeWarna = 'bg-red-600 text-white';
                ikonSvg    = '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>';
            } else if (isWarning) {
                warnaKelas = 'border-amber-200 bg-amber-50 text-amber-900';
                badgeWarna = 'bg-amber-500 text-white';
                ikonSvg    = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/>';
            }

            toast.className = `flex items-center gap-2.5 rounded-full border px-4 py-2.5 text-xs font-bold shadow-lg sm:text-sm ${warnaKelas}`;

            toast.innerHTML = `
                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full ${badgeWarna}">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">${ikonSvg}</svg>
                </span>
                <span class="leading-snug"></span>
                <button type="button" aria-label="Tutup notifikasi"
                        class="ml-1 rounded-full p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            `;

            toast.querySelector('span.leading-snug').textContent = pesan;
            container.appendChild(toast);

            const tutup = () => {
                toast.style.transform = 'translateY(-24px)';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            };

            const timer = setTimeout(tutup, durasi);
            toast.querySelector('button').addEventListener('click', () => {
                clearTimeout(timer);
                tutup();
            });

            requestAnimationFrame(() => {
                setTimeout(() => {
                    toast.style.transform = 'translateY(0)';
                    toast.style.opacity = '1';
                }, 20);
            });
        };

        @if ($toastPesan)
            window.addEventListener('DOMContentLoaded', function () {
                window.showToast(@json($toastPesan), @json($toastTipe));
            });
        @endif
    })();
</script>