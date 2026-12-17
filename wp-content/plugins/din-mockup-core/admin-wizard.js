(function () {
    var wiz = document.querySelector('.dm-wiz');
    if (!wiz) return;
    var form = document.getElementById('post');
    var stepInput = document.getElementById('dm-wizard-step');
    var tabs = wiz.querySelectorAll('[role=tab]');
    var panes = wiz.querySelectorAll('.dm-wiz-pane');
    var step = +wiz.dataset.step || 1;

    function go(n) {
        step = Math.max(1, Math.min(4, n));
        stepInput.value = step;
        wiz.dataset.onStep = step;
        panes.forEach(function (p) { p.hidden = +p.dataset.pane !== step; });
        tabs.forEach(function (t) {
            var n2 = +t.dataset.go;
            t.setAttribute('aria-selected', n2 === step ? 'true' : 'false');
            t.classList.toggle('is-done', n2 < step);
        });
        wiz.querySelector('[data-nav="-1"]').style.visibility = step === 1 ? 'hidden' : '';
        wiz.querySelector('[data-nav="1"]').style.visibility = step === 4 ? 'hidden' : '';
        if (step === 4) refreshChecks();
    }
    wiz.addEventListener('click', function (e) {
        var g = e.target.closest('[data-go]');
        if (g) { e.preventDefault(); go(+g.dataset.go); return; }
        var nav = e.target.closest('[data-nav]');
        if (nav) go(step + (+nav.dataset.nav));
    });

    // Step 1: uploading a ZIP saves immediately so its images can be picked.
    var file = document.getElementById('dm-package-file');
    var maxLabel = wiz.dataset.maxLabel || '';
    var fileError = wiz.querySelector('.dm-wiz-filerror');
    function formatSize(bytes) { return (bytes / 1048576).toFixed(1) + ' MB'; }
    function showFileError(message) {
        fileError.querySelector('p').textContent = message;
        fileError.hidden = false;
        wiz.querySelector('.dm-wiz-uploading').hidden = true;
        if (typeof fileError.scrollIntoView === 'function') fileError.scrollIntoView({ block: 'nearest' });
    }
    file.addEventListener('change', function () {
        if (!file.files.length) return;
        fileError.hidden = true;
        var maxBytes = +wiz.dataset.maxBytes || 0;
        if (maxBytes && file.files[0].size > maxBytes) {
            showFileError('“' + file.files[0].name + '” is ' + formatSize(file.files[0].size) + '. The maximum package size is ' + maxLabel + '. Choose a smaller ZIP.');
            file.value = '';
            return;
        }
        stepInput.value = step + 1; // after the upload, the reloaded wizard opens the next step (Details)
        wiz.querySelector('.dm-wiz-uploading').hidden = false;
        var save = wiz.querySelector('.dm-wiz-quicksave');
        save.disabled = false;
        if (form.requestSubmit) form.requestSubmit(save); else save.click();
    });
    var drop = wiz.querySelector('.dm-wiz-drop');
    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function () { drop.classList.remove('is-over'); });
    });
    drop.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.dataTransfer.files.length) { file.files = e.dataTransfer.files; file.dispatchEvent(new Event('change')); }
    });

    // Step 3: one Cover + toggled Gallery picks (in pick order).
    var pics = Array.prototype.slice.call(wiz.querySelectorAll('.dm-wiz-pic'));
    var galleryOrder = pics.filter(function (p) { return p.dataset.state === 'gallery'; })
        .sort(function (a, b) { return a.querySelector('.dm-wiz-order').value - b.querySelector('.dm-wiz-order').value; });
    function paint() {
        galleryOrder = galleryOrder.filter(function (p) { return p.dataset.state === 'gallery'; });
        pics.forEach(function (p) {
            var s = p.dataset.state, i = galleryOrder.indexOf(p);
            p.querySelector('.dm-wiz-main').checked = s === 'main';
            p.querySelector('.dm-wiz-gal').checked = s === 'gallery';
            p.querySelector('.dm-wiz-order').value = i >= 0 ? i + 1 : '';
            p.querySelector('.dm-wiz-alt').required = !!s;
            p.querySelector('.dm-wiz-setmain').setAttribute('aria-pressed', s === 'main' ? 'true' : 'false');
            p.querySelector('.dm-wiz-setgal').setAttribute('aria-pressed', s === 'gallery' ? 'true' : 'false');
            p.querySelector('.dm-wiz-tag').textContent = s === 'main' ? '★ Cover' : s === 'gallery' ? 'Gallery #' + (i + 1) : 'Not used';
        });
    }
    function setMain(p) {
        if (p.dataset.state === 'main') { p.dataset.state = ''; return; }
        pics.forEach(function (o) { if (o.dataset.state === 'main') o.dataset.state = ''; });
        p.dataset.state = 'main';
    }
    function toggleGallery(p) {
        if (p.dataset.state === 'gallery') p.dataset.state = '';
        else { p.dataset.state = 'gallery'; galleryOrder.push(p); }
    }
    pics.forEach(function (p) {
        p.querySelector('.dm-wiz-setmain').addEventListener('click', function () { setMain(p); paint(); });
        p.querySelector('.dm-wiz-setgal').addEventListener('click', function () { toggleGallery(p); paint(); });
        p.querySelector('.dm-wiz-pick').addEventListener('click', function () {
            var hasMain = pics.some(function (o) { return o.dataset.state === 'main'; });
            if (!hasMain && p.dataset.state !== 'gallery') setMain(p); else if (p.dataset.state !== 'main') toggleGallery(p);
            paint();
        });
    });
    paint();

    // Step 4: live checklist.
    function checked(sel) { return !!wiz.querySelector(sel + ':checked'); }
    function refreshChecks() {
        var main = pics.filter(function (p) { return p.dataset.state === 'main'; })[0];
        var state = {
            zip: wiz.querySelector('[data-check=zip]').dataset.ok === '1',
            details: document.getElementById('dm-title').value.trim() !== ''
                && (checked('input[name="tax_input[dm_collection][]"]') || wiz.querySelector('[name="dm_new_term[dm_collection]"]') && wiz.querySelector('[name="dm_new_term[dm_collection]"]').value.trim() !== '')
                && (checked('input[name="tax_input[dm_mockup_category][]"]') || wiz.querySelector('[name="dm_new_term[dm_mockup_category]"]') && wiz.querySelector('[name="dm_new_term[dm_mockup_category]"]').value.trim() !== ''),
            main: !!main && main.querySelector('.dm-wiz-alt').value.trim() !== ''
        };
        Object.keys(state).forEach(function (k) { wiz.querySelector('[data-check=' + k + ']').classList.toggle('is-ok', state[k]); });
        var t = wiz.querySelector('.dm-wiz-cardtitle');
        t.textContent = document.getElementById('dm-title').value.trim() || 'Untitled mockup';
        if (main) {
            var box = wiz.querySelector('.dm-wiz-cardimg');
            box.innerHTML = '';
            box.appendChild(main.querySelector('img').cloneNode());
        }
    }

    // Required alt text lives on a hidden step: jump there before the browser complains.
    form.addEventListener('invalid', function (e) {
        var pane = e.target.closest('.dm-wiz-pane');
        if (pane) go(+pane.dataset.pane);
    }, true);

    go(step);
})();
