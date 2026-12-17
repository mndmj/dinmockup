// Full-view image viewer for the mockup detail gallery.
// Click the main image or the "View full" button to open it fitted to the screen.
// Click the image again to toggle 1:1 zoom (scrollable). Esc or the close button closes it.
(function () {
    var dialog = null;

    function build() {
        dialog = document.createElement('div');
        dialog.className = 'dm-viewer';
        dialog.hidden = true;
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', 'Image viewer');
        dialog.innerHTML = '<button type="button" class="dm-viewer-close" aria-label="Close image viewer" title="Close (Esc)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg></button>'
            + '<img alt="" data-zoom-hint="Click to zoom">';
        document.body.appendChild(dialog);

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog || event.target.classList.contains('dm-viewer-close')) {
                close();
                return;
            }
            if (event.target.tagName === 'IMG') {
                dialog.classList.toggle('is-zoomed');
                event.target.setAttribute('data-zoom-hint', dialog.classList.contains('is-zoomed') ? 'Click to fit' : 'Click to zoom');
            }
        });
    }

    function open(src, alt) {
        if (!dialog) build();
        var img = dialog.querySelector('img');
        img.src = src;
        img.alt = alt || '';
        dialog.classList.remove('is-zoomed');
        dialog.hidden = false;
        document.body.classList.add('dm-viewer-open');
        dialog.querySelector('.dm-viewer-close').focus();
    }

    function close() {
        if (!dialog || dialog.hidden) return;
        dialog.hidden = true;
        dialog.classList.remove('is-zoomed');
        document.body.classList.remove('dm-viewer-open');
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('.dm-detail-gallery-main img, .dm-view-full');
        if (!trigger) return;
        var main = document.querySelector('.dm-detail-gallery-main img');
        if (!main || !main.getAttribute('src')) return;
        event.preventDefault();
        open(main.currentSrc || main.src, main.alt);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') close();
    });
})();
