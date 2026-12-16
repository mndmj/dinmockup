document.addEventListener('click', event => {
    const shortcut = event.target.closest('[data-dm-live-filter]');
    if (!shortcut) return;

    const panel = shortcut.closest('.dm-controls').querySelector('details');
    panel.open = true;
    panel.querySelector(`input[name="${shortcut.dataset.dmLiveFilter}[]"]`).focus();
});
