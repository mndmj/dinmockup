document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || event.defaultPrevented) {
        return;
    }

    const toggle = document.querySelector('#masthead .dm-header-menu .hfe-nav-menu__toggle[aria-expanded="true"]');
    if (!toggle || !toggle.nextElementSibling?.matches('nav.hfe-dropdown')) {
        return;
    }

    event.preventDefault();
    toggle.click();
    toggle.focus({ preventScroll: true });
});
