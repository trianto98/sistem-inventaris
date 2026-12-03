function initializeConfirmDialogs() {
    const confirmedForms = new WeakSet();

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (event.defaultPrevented) {
            return;
        }

        if (confirmedForms.has(form)) {
            confirmedForms.delete(form);

            return;
        }

        const dialogId = form.dataset.confirmDialogTarget;

        if (!dialogId) {
            return;
        }

        const dialog = document.getElementById(dialogId);

        const submitter = event.submitter;

        event.preventDefault();

        // Fall back to the browser confirmation dialog.
        if (
            !(dialog instanceof HTMLDialogElement)
            || typeof dialog.showModal !== 'function'
        ) {
            const message = form.dataset.confirmMessage
                || 'Apakah kamu yakin ingin melanjutkan?';

            if (window.confirm(message)) {
                submitConfirmedForm(form, submitter);
            }

            return;
        }

        if (dialog.open) {
            return;
        }

        const previousFocus = document.activeElement;

        dialog.returnValue = '';

        dialog.addEventListener('close', () => {
            const accepted = dialog.returnValue === 'confirm';

            if (
                previousFocus instanceof HTMLElement
                && previousFocus.isConnected
            ) {
                previousFocus.focus({
                    preventScroll: true,
                });
            }

            if (accepted) {
                submitConfirmedForm(form, submitter);
            }
        }, { once: true });

        dialog.showModal();
    });

    function submitConfirmedForm(form, submitter) {
        confirmedForms.add(form);

        try {
            if (
                submitter
                && submitter.isConnected
                && submitter.form === form
            ) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        } finally {
            confirmedForms.delete(form);
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeConfirmDialogs,
        { once: true }
    );
} else {
    initializeConfirmDialogs();
}
