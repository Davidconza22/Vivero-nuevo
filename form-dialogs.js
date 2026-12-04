(() => {
    'use strict';

    document.querySelectorAll('dialog.vivero-dialog').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            dialog.close();
            if (dialog.dataset.closeHref) window.location.assign(dialog.dataset.closeHref);
        });

        dialog.addEventListener('cancel', (event) => {
            const closeHref = dialog.dataset.closeHref;
            if (!closeHref) return;
            event.preventDefault();
            window.location.assign(closeHref);
        });
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-dialog-open]');
        if (trigger) {
            const dialog = document.getElementById(trigger.dataset.dialogOpen);
            if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
            return;
        }

        const closeButton = event.target.closest('[data-dialog-close]');
        if (closeButton) {
            const dialog = closeButton.closest('dialog');
            if (dialog && dialog.open) dialog.close();
        }
    });

    document.querySelectorAll('dialog.vivero-dialog[data-auto-open]').forEach((dialog) => {
        if (dialog.open) dialog.close();
        dialog.showModal();
    });
})();
