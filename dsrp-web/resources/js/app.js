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
})();
