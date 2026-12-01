<?php
// Utilitaire pour l'upload des images côté utilisateur :
// Utilisé par BookController (pour l'upload des photos de couvertures de livres lors de l'ajout en
// bibliothèque personnelle) et par UserController (pour l'upload des avatars utilisateurs)

class ImageUploader
{
    public function upload(array $file, string $destination): string
    {
        // Traitement de l'image envoyée
        if (!isset($file['error'], $file['tmp_name'], $file['size'])
            || is_array($file['error'])
            || !is_string($file['tmp_name'])
            || !is_int($file['size'])
            || $file['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Veuillez sélectionner une image valide.');
            }
        
        // Vérification du type réel du fichier
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!in_array($mimeType, $allowedTypes, true)) {
            throw new RuntimeException('Format d\'image non-autorisé.');
        }

        // Vérification de la taille maximale autorisée (5Mo)
        $maxSize = 5 * 1024 * 1024;

        if ($file['size'] > $maxSize) {
            throw new RuntimeException('L\'image ne doit pas dépasser 5 Mo.');
        }

        if ($file['size'] <= 0) {
            throw new RuntimeException('Le fichier est vide.');
        }

        // Vérification de la structure de l'image
        if (getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('Le fichier envoyé n\'est pas une image valide.');
        }

        // Génération d'un nom de fichier unique
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $extension = $extensions[$mimeType];
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        // Définition du dossier de destination
        $allowedDestinations = ['books', 'avatars'];
        if (!in_array($destination, $allowedDestinations, true)) {
            throw new InvalidArgumentException('Destination non-autorisée');
        }
        $uploadDir = __DIR__ . '/../../uploads/' . $destination . '/';

        // Création du dossier s'il n'existe pas
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            throw new RuntimeException("Impossible de créer le dossier de destination.");
        }

        // Déplacement du fichier vers sa destination
        $filePath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new RuntimeException("Impossible d'enregistrer l'image.");
        }

        return $fileName;
    }

    public function delete(string $fileName, string $destination): void
    {
        // Vérification de la destination
        $allowedDestinations = ['books', 'avatars'];

        if (!in_array($destination, $allowedDestinations, true)) {
            throw new InvalidArgumentException('Destination non-autorisée');
        }

        // Protection contre les noms de fichiers dangereux
        if ($fileName === ''
        ||  basename($fileName) !== $fileName
        || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
            throw new InvalidArgumentException('Nom de fichier non-autorisé.');
        }

        // Construction du chemin
        $filePath = __DIR__ . '/../../uploads/' . $destination . '/' . $fileName;

        // Suppression si le fichier existe
        if (is_file($filePath) && !unlink($filePath)) {
            throw new RuntimeException("Impossible de supprimer l'image");
        }
    }
}