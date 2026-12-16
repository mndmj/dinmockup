document.querySelectorAll('.dm-filter-picker').forEach(picker => {
    const trigger = picker.querySelector('summary');
    const menu = picker.querySelector('nav');
    function close() {
        picker.open = false;
        trigger.focus({ preventScroll: true });
    }

    menu.querySelector('button').addEventListener('click', close);
    picker.addEventListener('keydown', event => {
        if (picker.open && event.key === 'Escape') close();
    });
    picker.addEventListener('toggle', () => {
        if (picker.open && menu.getBoundingClientRect().bottom > window.innerHeight) {
            menu.scrollIntoView({ block: 'nearest' });
        }
    });
    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) picker.open = false;
    }, true);
    picker.addEventListener('focusout', event => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) picker.open = false;
    });
});

document.querySelectorAll('.dm-controls .dm-filter').forEach(panel => {
    const toolbar = panel.closest('.dm-controls');
    const trigger = panel.querySelector('summary');
    const form = panel.querySelector('form');
    const close = form.querySelector('.dm-x');
    const apply = form.querySelector('.dm-apply');
    const inputs = [...form.querySelectorAll('input[type="checkbox"]')];
    const fields = document.createElement('div');
    const actions = document.createElement('div');
    fields.className = 'dm-filter-fields';
    actions.className = 'dm-filter-actions';
    form.append(fields, actions);
    actions.append(apply);
    let opener = trigger;

    const groups = [...form.querySelectorAll('fieldset')].map(fieldset => {
        const legend = fieldset.querySelector('legend');
        const details = document.createElement('details');
        const summary = document.createElement('summary');
        const value = document.createElement('span');
        const key = fieldset.querySelector('input').name.replace('[]', '');
        details.className = 'dm-choice';
        value.className = 'dm-choice-value';
        summary.append(legend.textContent, value);
        legend.hidden = true;
        details.append(summary, fieldset);
        fields.append(details);
        details.addEventListener('toggle', () => {
            if (details.open) {
                for (const group of groups) {
                    if (group.details !== details) group.details.open = false;
                }
            }
        });
        return { key, details, summary, value };
    });

    function update() {
        for (const { details, value } of groups) {
            const names = [...details.querySelectorAll('input:checked')].map(input => input.closest('label').textContent.trim());
            value.textContent = names.length > 1 ? names.length + ' selected' : names[0] || 'Any';
        }
        apply.disabled = !inputs.some(input => input.checked !== input.defaultChecked);
    }

    form.addEventListener('change', update);
    update();

    for (const shortcut of toolbar.querySelectorAll('[data-dm-live-filter]')) {
        const group = groups.find(item => item.key === shortcut.dataset.dmLiveFilter);
        if (!group) continue;
        shortcut.addEventListener('click', event => {
            // The shared Elementor handler would focus an input in a collapsed group.
            event.stopPropagation();
            opener = shortcut;
            panel.open = true;
            group.details.open = true;
            group.summary.focus({ preventScroll: true });
        });
    }

    trigger.addEventListener('click', () => { opener = trigger; });
    panel.addEventListener('toggle', () => {
        if (panel.open) {
            if (opener === trigger) close.focus({ preventScroll: true });
            if (form.getBoundingClientRect().bottom > window.innerHeight) {
                form.scrollIntoView({ block: 'nearest' });
            }
            return;
        }
        form.reset();
        for (const group of groups) group.details.open = false;
        update();
    });

    function dismiss() {
        panel.open = false;
        opener.focus({ preventScroll: true });
    }

    close.addEventListener('click', event => {
        event.stopPropagation();
        dismiss();
    });
    document.addEventListener('click', event => {
        if (!panel.open || panel.contains(event.target) || event.target.closest('[data-dm-live-filter]')) return;
        if (getComputedStyle(form).position === 'fixed') {
            event.preventDefault();
            event.stopPropagation();
            dismiss();
        } else {
            panel.open = false;
        }
    }, true);
    panel.addEventListener('keydown', event => {
        if (!panel.open) return;
        if (event.key === 'Escape') {
            event.stopPropagation();
            dismiss();
        }
        if (event.key !== 'Tab') return;
        const controls = [...form.querySelectorAll('button:enabled, summary, input:enabled')].filter(el => el.getClientRects().length);
        const first = controls[0];
        const last = controls.at(-1);
        if (event.shiftKey && event.target === first || !event.shiftKey && event.target === last) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    });
});
