// Prévisualisation de la photo importée dans le formulaire d'ajout de livre

document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('image');
    const preview = document.getElementById('book-preview');

    // Vérifie que les deux éléments existent sur la page
    if (!fileInput || !preview) {
        return;
    }

    // Conserve l'image initiale pour pouvoir la restaurer
    const initialImage = preview.src;

    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];

        // Aucun fichier sélectionné : retour à l'image initiale
        if (!file) {
            preview.src = initialImage;
            return;
        }

        // Vérifie que le fichier est bien une image acceptée
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!allowedTypes.includes(file.type)) {
            fileInput.value = '';
            preview.src = initialImage;
            alert('Veuillez sélectionner une image JPEG, PNG ou WebP.');
            return;
        }

        // Crée une URL temporaire pour afficher l'image
        const imageUrl = URL.createObjectURL(file);

        preview.onload = () => {
            URL.revokeObjectURL(imageUrl);
        };

        preview.src = imageUrl;
    });
});
