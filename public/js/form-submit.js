document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const dismissButton = event.target.closest('[data-dismiss-flash]');
    if (dismissButton) {
        dismissButton.closest('[data-dismissible-flash]')?.remove();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-disable-on-submit')) {
        return;
    }

    if (event.defaultPrevented) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');

    if (submitter) {
        const loadingText = form.dataset.loadingText || submitter.dataset.loadingText || 'Enregistrement...';
        if (submitter instanceof HTMLInputElement) {
            submitter.value = loadingText;
        } else {
            submitter.textContent = loadingText;
        }
    }

    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
        button.disabled = true;
    });
});
