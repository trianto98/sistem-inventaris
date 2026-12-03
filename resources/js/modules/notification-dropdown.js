function initializeNotificationDropdown() {
    const dropdown = document.getElementById(
        'notification-dropdown'
    );

    const toggle = document.getElementById(
        'notification-toggle'
    );

    const panel = document.getElementById(
        'notification-panel'
    );

    const profileDropdown = document.getElementById(
        'profile-dropdown'
    );

    const sidebarToggle = document.getElementById(
        'sidebar-toggle'
    );

    const shell = document.getElementById(
        'app-shell'
    );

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

    function closeDropdown({
        restoreFocus = false,
    } = {}) {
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

    dropdown.addEventListener('toggle', () => {
        synchronizeState();

        if (!dropdown.open) {
            return;
        }

        // A mobile drawer must take priority.
        if (shell?.dataset.sidebarOpen === 'true') {
            closeDropdown();

            return;
        }

        // Do not display both dropdowns together.
        if (profileDropdown?.open) {
            profileDropdown.open = false;
        }
    });

    profileDropdown?.addEventListener(
        'toggle',
        () => {
            if (profileDropdown.open) {
                closeDropdown();
            }
        }
    );

    // Close when clicking outside.
    document.addEventListener('click', (event) => {
        if (
            dropdown.open
            && !dropdown.contains(event.target)
        ) {
            closeDropdown();
        }
    });

    // Close on Escape.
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

    // Close when keyboard focus leaves the component.
    dropdown.addEventListener('focusout', (event) => {
        if (
            event.relatedTarget
            && !dropdown.contains(event.relatedTarget)
        ) {
            closeDropdown();
        }
    });

    // Close before opening the mobile sidebar.
    sidebarToggle?.addEventListener(
        'click',
        () => closeDropdown(),
        { capture: true }
    );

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

    const panelMedia = window.matchMedia(
        '(min-width: 40rem)'
    );

    panelMedia.addEventListener('change', () => {
        closeDropdown({
            restoreFocus: panel.contains(
                document.activeElement
            ),
        });
    });

    // Reset when restoring a page from browser history.
    window.addEventListener('pageshow', () => {
        closeDropdown({
            restoreFocus: panel.contains(
                document.activeElement
            ),
        });
    });

    synchronizeState();
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeNotificationDropdown,
        { once: true }
    );
} else {
    initializeNotificationDropdown();
}
