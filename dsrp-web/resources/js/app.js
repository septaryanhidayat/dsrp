(function () {
    const swUrl = document.body?.dataset?.swUrl || '/sw.js';
    const dismissKey = 'dsrp_pwa_dismiss_until';
    let deferredPrompt = null;

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function toggleInstallButtons(show) {
        document.querySelectorAll('[data-pwa-install]').forEach((el) => {
            el.classList.toggle('hidden', !show);
        });
    }

    function syncOnlineState() {
        const bar = document.getElementById('dsrp-offline-bar');
        if (!bar) return;
        bar.classList.toggle('hidden', navigator.onLine);
    }

    window.addEventListener('online', syncOnlineState);
    window.addEventListener('offline', syncOnlineState);
    document.addEventListener('DOMContentLoaded', syncOnlineState);

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(swUrl, { scope: '/' }).catch(() => {});
        });
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (isStandalone()) return;

        toggleInstallButtons(true);

        const until = parseInt(localStorage.getItem(dismissKey) || '0', 10);
        if (Date.now() < until) return;

        const banner = document.getElementById('dsrp-pwa-install-banner');
        if (banner) banner.classList.remove('hidden');
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        toggleInstallButtons(false);
        const banner = document.getElementById('dsrp-pwa-install-banner');
        if (banner) banner.classList.add('hidden');
    });

    window.dsrpPromptPwaInstall = async function () {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        try {
            await deferredPrompt.userChoice;
        } catch (_) {}
        deferredPrompt = null;
        toggleInstallButtons(false);
        const banner = document.getElementById('dsrp-pwa-install-banner');
        if (banner) banner.classList.add('hidden');
    };

    window.dsrpDismissPwaBanner = function () {
        localStorage.setItem(dismissKey, String(Date.now() + 7 * 24 * 60 * 60 * 1000));
        const banner = document.getElementById('dsrp-pwa-install-banner');
        if (banner) banner.classList.add('hidden');
    };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form && form.action && form.action.includes('/logout') && navigator.serviceWorker?.controller) {
            navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_PAGES_CACHE' });
        }
    });

    // Global AI Processing & Countdown Overlay Controller
    let aiTimerId = null;
    window.dsrpShowAiLoader = function (opts) {
        const modal = document.getElementById('dsrp-ai-loader');
        if (!modal) return;
        const total = Math.max(5, parseInt((opts && opts.seconds) || 16, 10));
        const titleEl = document.getElementById('dsrp-ai-loader-title');
        const descEl = document.getElementById('dsrp-ai-loader-desc');
        const timerEl = document.getElementById('dsrp-ai-loader-timer');
        const barEl = document.getElementById('dsrp-ai-loader-bar');

        if (titleEl) titleEl.textContent = (opts && opts.title) || 'Memproses Analisa Cerdas...';
        if (descEl) descEl.textContent = (opts && opts.desc) || 'Mohon tunggu sebentar, proses ini membutuhkan beberapa detik.';

        let elapsed = 0;
        const updateTick = function () {
            const remaining = total - elapsed;
            if (timerEl) {
                timerEl.textContent = remaining > 0
                    ? ('Mohon tunggu \u2022 Hitung mundur ' + remaining + ' detik...')
                    : ('Menyusun hasil akhir... (' + elapsed + ' detik)');
            }
            if (barEl) {
                const pct = remaining > 0
                    ? Math.min(92, Math.max(10, Math.round(((elapsed + 1) / total) * 90)))
                    : 95;
                barEl.style.width = pct + '%';
            }
            elapsed++;
        };

        if (aiTimerId) clearInterval(aiTimerId);
        updateTick();
        modal.classList.remove('hidden');
        aiTimerId = setInterval(updateTick, 1000);
    };

    window.dsrpHideAiLoader = function () {
        if (aiTimerId) {
            clearInterval(aiTimerId);
            aiTimerId = null;
        }
        const modal = document.getElementById('dsrp-ai-loader');
        if (modal) modal.classList.add('hidden');
    };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || !form.matches || !form.matches('form[data-ai-loader="1"]')) return;
        if (form.dataset.aiSubmitting === '1') {
            e.preventDefault();
            return;
        }
        form.dataset.aiSubmitting = '1';
        const btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
        }
        window.dsrpShowAiLoader({
            title: form.dataset.aiTitle || 'Memproses Analisa Cerdas...',
            desc: form.dataset.aiDesc || 'Mohon tunggu sebentar, sistem sedang memproses permintaan Anda.',
            seconds: parseInt(form.dataset.aiSeconds || '16', 10),
        });
    });

    window.addEventListener('pageshow', () => {
        window.dsrpHideAiLoader();
        document.querySelectorAll('form[data-ai-submitting="1"]').forEach((f) => {
            delete f.dataset.aiSubmitting;
            const b = f.querySelector('button[type="submit"]');
            if (b) {
                b.disabled = false;
                b.classList.remove('opacity-75');
            }
        });
    });
})();
