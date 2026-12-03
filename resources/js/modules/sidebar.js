function initializeSidebar() {
    const shell = document.getElementById('app-shell');
    const sidebar = document.getElementById('app-sidebar');
    const main = document.getElementById('app-main');
    const skipLink = document.getElementById('app-skip-link');

    const toggle = document.getElementById('sidebar-toggle');
    const closeButton = document.getElementById('sidebar-close');
    const backdrop = document.getElementById('sidebar-backdrop');

    // Authentication pages and the old admin layout
    // do not have these elements.
    if (
        !shell ||
        !sidebar ||
        !main ||
        !toggle ||
        !closeButton ||
        !backdrop
    ) {
        return;
    }

    if (shell.dataset.sidebarReady === 'true') {
        return;
    }

    const desktopMedia = window.matchMedia(
        '(min-width: 64rem)'
    );

    const focusableSelector = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(',');

    let isOpen = false;
    let previousFocus = null;

    function getFocusableElements() {
        return [...sidebar.querySelectorAll(focusableSelector)]
            .filter((element) => {
                return element.getClientRects().length > 0
                    && element.tabIndex >= 0
                    && !element.closest('[inert]');
            });
    }

    function setBackgroundInert(value) {
        main.inert = value;

        if (skipLink) {
            skipLink.inert = value;
        }
    }

    function updateToggle(expanded) {
        toggle.setAttribute(
            'aria-expanded',
            String(expanded)
        );

        toggle.setAttribute(
            'aria-label',
            expanded ? 'Tutup sidebar' : 'Buka sidebar'
        );
    }

    function openSidebar() {
        if (desktopMedia.matches || isOpen) {
            return;
        }

        previousFocus = document.activeElement;
        isOpen = true;

        shell.dataset.sidebarOpen = 'true';

        sidebar.inert = false;

        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');
        sidebar.removeAttribute('aria-hidden');

        updateToggle(true);

        document.body.classList.add(
            'sidebar-scroll-locked'
        );

        // Move focus into the drawer before
        // disabling access to the background.
        closeButton.focus({
            preventScroll: true,
        });

        setBackgroundInert(true);
    }

    function closeSidebar({ restoreFocus = true } = {}) {
        if (desktopMedia.matches) {
            return;
        }

        const wasOpen = isOpen;

        isOpen = false;
        shell.dataset.sidebarOpen = 'false';

        setBackgroundInert(false);

        updateToggle(false);

        document.body.classList.remove(
            'sidebar-scroll-locked'
        );

        if (wasOpen && restoreFocus) {
            const target =
                previousFocus instanceof HTMLElement
                && previousFocus.isConnected
                && previousFocus.getClientRects().length > 0
                    ? previousFocus
                    : toggle;

            target.focus({
                preventScroll: true,
            });
        }

        sidebar.inert = true;

        sidebar.removeAttribute('role');
        sidebar.removeAttribute('aria-modal');
        sidebar.setAttribute('aria-hidden', 'true');

        previousFocus = null;
    }

    function synchronizeViewport() {
        const activeElement = document.activeElement;

        if (desktopMedia.matches) {
            isOpen = false;
            previousFocus = null;

            shell.dataset.sidebarOpen = 'false';

            sidebar.inert = false;
            setBackgroundInert(false);

            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            sidebar.removeAttribute('aria-hidden');

            updateToggle(false);

            document.body.classList.remove(
                'sidebar-scroll-locked'
            );

            // The mobile buttons disappear on desktop.
            // Move focus to a visible navigation link.
            if (
                activeElement === closeButton ||
                activeElement === toggle
            ) {
                sidebar.querySelector('a[href]')?.focus({
                    preventScroll: true,
                });
            }

            return;
        }

        closeSidebar({
            restoreFocus: false,
        });

        // Move focus away from the hidden desktop
        // sidebar when switching to a smaller screen.
        if (sidebar.contains(activeElement)) {
            toggle.focus({
                preventScroll: true,
            });
        }
    }

    function handleKeyboard(event) {
        if (!isOpen || desktopMedia.matches) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeSidebar();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusableElements = getFocusableElements();

        if (focusableElements.length === 0) {
            event.preventDefault();
            sidebar.focus();
            return;
        }

        const firstElement = focusableElements[0];

        const lastElement =
            focusableElements[focusableElements.length - 1];

        const activeElement = document.activeElement;

        if (!sidebar.contains(activeElement)) {
            event.preventDefault();

            if (event.shiftKey) {
                lastElement.focus();
            } else {
                firstElement.focus();
            }

            return;
        }

        if (
            event.shiftKey
            && (
                activeElement === firstElement
                || activeElement === sidebar
            )
        ) {
            event.preventDefault();
            lastElement.focus();
            return;
        }

        if (
            !event.shiftKey
            && activeElement === lastElement
        ) {
            event.preventDefault();
            firstElement.focus();
        }
    }

    toggle.addEventListener('click', () => {
        if (isOpen) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    closeButton.addEventListener('click', () => {
        closeSidebar();
    });

    backdrop.addEventListener('click', () => {
        closeSidebar();
    });

    document.addEventListener('keydown', handleKeyboard);

    desktopMedia.addEventListener(
        'change',
        synchronizeViewport
    );

    window.addEventListener('pageshow', () => {
        synchronizeViewport();
    });

    shell.dataset.sidebarReady = 'true';

    synchronizeViewport();
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeSidebar,
        { once: true }
    );
} else {
    initializeSidebar();
}
