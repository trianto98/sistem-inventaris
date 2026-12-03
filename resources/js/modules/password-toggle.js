document.querySelectorAll('[data-password-toggle]')
    .forEach((button) => {
        const targetId = button.dataset.passwordTarget;

        const input = document.getElementById(targetId);

        const label = button.querySelector(
            '[data-password-label]'
        );

        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const isHidden = input.type === 'password';

            input.type = isHidden
                ? 'text'
                : 'password';

            button.setAttribute(
                'aria-pressed',
                String(isHidden)
            );

            button.setAttribute(
                'aria-label',
                isHidden
                    ? 'Sembunyikan password'
                    : 'Tampilkan password'
            );

            if (label) {
                label.textContent = isHidden
                    ? 'Sembunyikan'
                    : 'Lihat';
            }
        });
    });
