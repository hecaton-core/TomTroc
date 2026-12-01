<?php

// Classe dédiée à la gestion des livres
class BookController
{
    use CsrfTrait;

    // Méthode pour l'affichage de la page "Nos livres à l'échange" (action=catalog)
    public function catalog(): void
    {
        $bookRepository = new BookRepository();

        $search = trim($_GET['search'] ?? '');

        if ($search !== '') {
            $books = $bookRepository->search($search);
        } else {
            $books = $bookRepository->findAll();
        }

        require __DIR__ . '/../../views/books.php';
    }

    // Méthode pour l'affichage d'une page livre (action=book)
    public function book(): void
    {
        $bookRepository = new BookRepository();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        $book = $id > 0 ? $bookRepository->findById($id) : null;

        if ($book === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/404.php';
            return;
        }
        
        // Récupération du propriétaire du livre
        $userRepository = new UserRepository();
        $owner = $userRepository->findById($book->getUserId());
        
        require __DIR__ . '/../../views/book.php';
    }

    // Méthode pour l'affichage du formulaire d'ajout de livre dans la bibliothèque personnelle
    public function addBook(): void
    {
        // Vérification de la connexion de l'utilisateur
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        // Génération du token CSRF pour le formuulaire
        $this->generateCsrfToken();

        // Affichage de la vue
        require __DIR__ . '/../../views/add-book.php';
    }

    // Méthode pour le traitement du formulaire d'ajout de livre dans la bibliothèque personnelle
    public function storeBook(): void
    {
        // Vérification de l'utilisateur connecté
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        // Vérification du token CSRF
        $this->verifyCsrfToken();

        // Récupération du contenu des champs
        $title = $_POST['title'] ?? '';
        $author = $_POST['author'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? '';

        // Vérification du type de données reçues
        if (!is_string($title)
            || !is_string($author)
            || !is_string($description)
            || !is_string($status)) {
                http_response_code(400);
                exit('Données invalides.');
            }

        // Suppression des espaces inutiles
        $title = trim($title);
        $author = trim($author);
        $description = trim($description);

        // Vérification des champs obligatoires
        if ($title === ''
            || mb_strlen($title) > 255
            || $author === ''
            || mb_strlen($author) > 150
            || mb_strlen($description) < 7
            || !in_array($status, ['disponible', 'indisponible', 'me_contacter'], true)) {
                http_response_code(400);
                exit('Veuillez renseigner correctement tous les champs.');
            }

        // Traitement de l'image envoyée
        if (!isset($_FILES['image'])
            || !is_array($_FILES['image'])
            || is_array($_FILES['image']['error'] ?? null)
            || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                exit('Veuillez sélectionner une image valide.');
            }
        
        // Vérification du type réel du fichier
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($_FILES['image']['tmp_name']);
        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!in_array($mimeType, $allowedTypes, true)) {
            http_response_code(400);
            exit('Format d\'image non-autorisé.');
        }

        // Vérification de la taille maximale autorisée (5Mo)
        $maxSize = 5 * 1024 * 1024;

        if ($_FILES['image']['size'] > $maxSize) {
            http_response_code(400);
            exit('L\'image ne doit pas dépasser 5 Mo.');
        }

        // Vérification de la structure de l'image
        if (getimagesize($_FILES['image']['tmp_name']) === false) {
            http_response_code(400);
            exit('Le fichier envoyé n\'est pas une image valide');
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
        $uploadDir = __DIR__ . '/../../uploads/books/';

        // Création du dossier s'il n'existe pas
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            http_response_code(500);
            exit('Impossible de créer le dossier de destination.');
        }

        // Déplacement du fichier vers sa destination
        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
            http_response_code(500);
            exit('Impossible d\'enregistrer l\'image.');
        }

        // Création de l'objet Book
        $book = new Book();

        $book->setTitle($title);
        $book->setAuthor($author);
        $book->setDescription($description);
        $book->setStatus($status);
        $book->setImage($fileName);
        $book->setUserId((int) $_SESSION['user_id']);

        // Enregistrement via BookRepository
        $bookRepository = new BookRepository();

        try {
            $bookRepository->add($book);
        } catch (Throwable $e) {
            // Nettoyage de l'image si l'enregistrement échoue
            if (is_file($destination)) {
                unlink($destination);
            }
            error_log($e);
            http_response_code(500);
            exit('Une erreur est survenue lors de l\'ajout du livre');
        }

        // Redirection vers la page de profil
        header('Location: index.php?action=profile');
        exit;
    }

    // Méthode pour la suppression d'un livre dans la bibliothèque personnelle
    public function deleteBook(): void
    {
        // Vérification de la connexion
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        // Vérification de la méthode HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=profile');
            exit;
        }

        // Vérification du token CSRF
        $this->verifyCsrfToken();

        // Récupération des identifiants
        $userId = (int) $_SESSION['user_id'];
        $bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

        // Vérification de l'identifiant du livre
        if ($bookId === false
        || $bookId === null
        || $bookId <= 0) {
            header('Location: index.php?action=profile');
            exit;
        }

        // Suppression du livre
        $bookRepository = new BookRepository();
        $deleted = $bookRepository->delete($bookId, $userId);

        // Retour au profil
        header('Location: index.php?action=profile');
        exit;
    }
};