// Script de prévisualisation du nouvel avatar avant son enregistrement en BDD

const avatarInput = document.getElementById('avatar-input');
const avatarPreview = document.querySelector('.profile-avatar img');

avatarInput.addEventListener('change', function () {
    const file = this.files[0];

    if (!file) {
        return;
    }

    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        return;
    }

    const imageUrl = URL.createObjectURL(file);

    avatarPreview.src = imageUrl;

    avatarPreview.onload = function () {
        URL.revokeObjectURL(imageUrl);
    };
});