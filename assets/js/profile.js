// Gestion de confirmation de nouveau mot de passe en cas de changement

document.addEventListener('DOMContentLoaded', function () {
    const profileForm = document.getElementById('profile-form');
    const dialog = document.getElementById('password-dialog');

    if (!profileForm || !dialog) {
        return;
    }

    const passwordInput = profileForm.elements['password'];
    const confirmation = document.getElementById('password-confirmation');
    const dialogInput = document.getElementById('password-dialog-input');
    const error = document.getElementById('password-dialog-error');

    const confirmButton = document.getElementById('password-dialog-confirm');
    const cancelButton = document.getElementById('password-dialog-cancel');

    let confirmed = false;

    profileForm.addEventListener('submit', function (event) {
        if (passwordInput.value === '') {
            confirmation.value = '';
            return;
        }

        if (!confirmed) {
            event.preventDefault();

            dialogInput.value = '';
            error.hidden = true;

            dialog.showModal();
            dialogInput.focus();
        }
    });

    confirmButton.addEventListener('click', function () {
        if (dialogInput.value !== passwordInput.value) {
            error.hidden = false;
            return;
        }

        confirmation.value = dialogInput.value;
        confirmed = true;

        dialog.close();
        profileForm.requestSubmit();
    });

    cancelButton.addEventListener('click', function () {
        confirmation.value = '';
        dialog.close();
    });
});