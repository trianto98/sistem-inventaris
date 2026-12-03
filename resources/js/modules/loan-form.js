const form = document.getElementById('loan-create-form');
if (form) {
    for (const row of form.querySelectorAll('[data-loan-row]')) {
        const checkbox = row.querySelector('[data-loan-select]');
        const sync = () => {
            for (const input of row.querySelectorAll('[data-loan-field]')) input.disabled = !checkbox.checked;
        };
        checkbox.addEventListener('change', sync);
        sync();
    }
}
