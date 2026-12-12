@php
    $toastPesan = session('success')
        ?? session('sukses')
        ?? session('status')
        ?? session('info')
        ?? session('error')
        ?? ($errors->any() ? $errors->first() : null);

    $toastTipe = (session('error') || $errors->any())
        ? 'error'
        : (session('warning') ? 'warning' : 'success');
@endphp

<div id="global-toast-container"
     aria-live="polite"
     style="position: fixed; top: 20px; left: 50%; z-index: 99999; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 10px; pointer-events: none; width: max-content; max-width: 92vw;">
</div>

<script>
    (function () {
        if (window.__bungkusinToastInitialized) return;
        window.__bungkusinToastInitialized = true;

        const container = document.getElementById('global-toast-container');
        if (!container) return;

        window.showToast = function (pesan, tipe = 'success', durasi = 3500) {
            if (!pesan) return;

            const isError   = tipe === 'error';
            const isWarning = tipe === 'warning';

            const toast = document.createElement('div');
            toast.setAttribute('role', isError ? 'alert' : 'status');

            let bgColor     = '#ecfdf5';
            let borderColor = '#6ee7b7';
            let textColor   = '#065f46';
            let badgeBg     = '#059669';
            let ikonSvg     = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>';

            if (isError) {
                bgColor     = '#fef2f2';
                borderColor = '#fca5a5';
                textColor   = '#991b1b';
                badgeBg     = '#dc2626';
                ikonSvg     = '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>';
            } else if (isWarning) {
                bgColor     = '#fffbeb';
                borderColor = '#fcd34d';
                textColor   = '#92400e';
                badgeBg     = '#d97706';
                ikonSvg     = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/>';
            }

            Object.assign(toast.style, {
                pointerEvents: 'auto',
                display: 'flex',
                alignItems: 'center',
                gap: '10px',
                borderRadius: '9999px',
                border: `1px solid ${borderColor}`,
                backgroundColor: bgColor,
                color: textColor,
                padding: '10px 16px',
                fontSize: '0.875rem',
                fontWeight: '700',
                boxShadow: '0 14px 30px -6px rgba(0, 0, 0, 0.16), 0 4px 10px -2px rgba(0, 0, 0, 0.06)',
                transform: 'translateY(-24px)',
                opacity: '0',
                transition: 'transform 0.32s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.32s ease',
            });

            toast.innerHTML = `
                <span style="display: grid; place-items: center; width: 22px; height: 22px; border-radius: 9999px; background-color: ${badgeBg}; color: #ffffff; flex-shrink: 0;">
                    <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">${ikonSvg}</svg>
                </span>
                <span class="toast-msg-text" style="line-height: 1.35;"></span>
                <button type="button" aria-label="Tutup notifikasi"
                        style="margin-left: 4px; border: none; background: transparent; color: inherit; opacity: 0.65; cursor: pointer; padding: 2px 4px; border-radius: 9999px; display: inline-flex; align-items: center;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            `;

            toast.querySelector('.toast-msg-text').textContent = pesan;
            container.appendChild(toast);

            let sudahDitutup = false;
            const tutup = () => {
                if (sudahDitutup) return;
                sudahDitutup = true;
                toast.style.transform = 'translateY(-24px)';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 340);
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

        function jalankanToastAwal() {
            @if ($toastPesan)
                window.showToast(@json($toastPesan), @json($toastTipe), 3500);
            @endif

            // Otomatis hilangkan sisa banner flash statis di halaman lain jika masih ada
            document.querySelectorAll('main .bg-emerald-50, main .bg-red-50').forEach((el) => {
                const teks = (el.textContent || '').trim();
                if (!teks || el.closest('form') || el.closest('table')) return;
                el.style.display = 'none';
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', jalankanToastAwal);
        } else {
            jalankanToastAwal();
        }
    })();
</script>