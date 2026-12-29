// Ukuran kertas (A4 / A5) of the patient letters. The choice (buttons of erm/partials/surat-kertas.blade.php) is kept
// per browser and added as ?kertas= to every .js-surat-kertas link just before it is used.
window.SuratKertas = (function () {
    const KEY = 'surat_kertas';
    let pilihan = 'a4';
    try { if (localStorage.getItem(KEY) === 'a5') pilihan = 'a5'; } catch (e) { /* no storage: only for this page */ }

    function url(href) {
        const u = new URL(href, window.location.href);
        u.searchParams.set('kertas', pilihan);
        return u.href;
    }
    function refresh() {
        document.querySelectorAll('[data-surat-kertas]').forEach(function (btn) {
            const aktif = btn.getAttribute('data-surat-kertas') === pilihan;
            btn.classList.toggle('btn-primary', aktif);
            btn.classList.toggle('btn-outline-primary', !aktif);
            btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
    }

    // Capture phase: before erm-pdf-preview.js reads the href (hover already fetches the PDF)
    ['mouseover', 'focusin', 'touchstart', 'mousedown', 'click'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            const link = e.target.closest && e.target.closest('a.js-surat-kertas');
            if (link) link.href = url(link.href);
        }, { capture: true, passive: true });
    });
    document.addEventListener('click', function (e) {
        const btn = e.target.closest && e.target.closest('[data-surat-kertas]');
        if (!btn) return;
        pilihan = btn.getAttribute('data-surat-kertas') === 'a5' ? 'a5' : 'a4';
        try { localStorage.setItem(KEY, pilihan); } catch (err) { /* see above */ }
        refresh();
    });
    // Buttons in a modal that is loaded later
    if (window.jQuery) window.jQuery(document).on('show.bs.modal', refresh);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refresh);
    else refresh();

    return { url: url, get: function () { return pilihan; } };
})();
