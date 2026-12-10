(() => {
    'use strict';
    const host = window.chrome?.webview;
    if (!host || window.top !== window) return;

    // Keep the startup window across the redirect from the landing page to the club.
    const key = 'khaib-desktop-update-startup';
    try {
        if (sessionStorage.getItem(key) === null) sessionStorage.setItem(key, String(Date.now() + 7000));
    } catch { return; }
    const stopStartupUpdate = () => sessionStorage.setItem(key, '0');
    window.addEventListener('pointerdown', stopStartupUpdate, {capture: true, once: true});
    window.addEventListener('keydown', stopStartupUpdate, {capture: true, once: true});

    let progress;
    host.addEventListener('message', ({data}) => {
        if (data?.channel !== 'khaib-desktop-update') return;
        if (progress && !data.installing) {
            progress.close();
            progress.remove();
            progress = null;
        }
        if (!data.available || data.installing || data.error
            || Date.now() >= Number(sessionStorage.getItem(key)) || document.querySelector('dialog[open]')) return;

        stopStartupUpdate();
        progress = document.createElement('dialog');
        progress.className = 'store-dialog desktop-sync-dialog';
        progress.setAttribute('aria-label', 'Обновление игры');
        progress.addEventListener('cancel', event => event.preventDefault());
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.textContent = 'Загружаем версию ' + data.release + ' с сайта игры…';
        progress.append(status);
        document.body.append(progress);
        progress.showModal();
        host.postMessage('khaib-update-install');
    });
})();
