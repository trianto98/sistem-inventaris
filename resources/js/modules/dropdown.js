function initializeProfileDropdown() {
    const dropdown = document.getElementById(
        'profile-dropdown'
    );

    const toggle = document.getElementById(
        'profile-toggle'
    );

    const panel = document.getElementById(
        'profile-panel'
    );

    const shell = document.getElementById(
        'app-shell'
    );

    const sidebarToggle = document.getElementById(
        'sidebar-toggle'
    );

    // Other layouts do not contain a profile dropdown.
    if (!dropdown || !toggle || !panel) {
        return;
    }

    if (dropdown.dataset.dropdownReady === 'true') {
        return;
    }

    dropdown.dataset.dropdownReady = 'true';

    function synchronizeState() {
        toggle.setAttribute(
            'aria-expanded',
            String(dropdown.open)
        );
    }

    function closeDropdown({ restoreFocus = false } = {}) {
        if (!dropdown.open) {
            return;
        }

        dropdown.open = false;

        synchronizeState();

        if (
            restoreFocus
            && !toggle.closest('[inert]')
            && toggle.getClientRects().length > 0
        ) {
            toggle.focus({
                preventScroll: true,
            });
        }
    }

    // Native details state synchronization.
    dropdown.addEventListener('toggle', () => {
        synchronizeState();

        // The profile dropdown and mobile sidebar
        // must not be open simultaneously.
        if (
            dropdown.open
            && shell?.dataset.sidebarOpen === 'true'
        ) {
            closeDropdown();
        }
    });

    // Close when clicking outside the dropdown.
    document.addEventListener('click', (event) => {
        if (
            dropdown.open
            && !dropdown.contains(event.target)
        ) {
            closeDropdown();
        }
    });

    // Close on Escape and restore focus.
    document.addEventListener('keydown', (event) => {
        if (
            event.key !== 'Escape'
            || event.defaultPrevented
            || !dropdown.open
        ) {
            return;
        }

        event.preventDefault();

        closeDropdown({
            restoreFocus: true,
        });
    });

    // Close when keyboard focus leaves the dropdown.
    dropdown.addEventListener('focusout', (event) => {
        if (
            event.relatedTarget
            && !dropdown.contains(event.relatedTarget)
        ) {
            closeDropdown();
        }
    });

    // Close before the mobile sidebar opens.
    sidebarToggle?.addEventListener(
        'click',
        () => closeDropdown(),
        { capture: true }
    );

    // Reset dropdown state when crossing
    // the desktop breakpoint.
    const desktopMedia = window.matchMedia(
        '(min-width: 64rem)'
    );

    desktopMedia.addEventListener('change', () => {
        closeDropdown({
            restoreFocus: panel.contains(
                document.activeElement
            ),
        });
    });

    // Reset a restored page from browser history.
    window.addEventListener('pageshow', () => {
        closeDropdown();
    });

    synchronizeState();
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeProfileDropdown,
        { once: true }
    );
} else {
    initializeProfileDropdown();
}
