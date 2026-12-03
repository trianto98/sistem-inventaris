document.addEventListener('submit', (event) => {
    const button = event.submitter;

    if (!button || !button.hasAttribute('data-confirm')) {
        return;
    }

    const message = button.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
