<?php

// Classe dédiée à la gestion des livres
class BookController
{
    use AuthTrait, CsrfTrait;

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
        // Vérification de la connexion de l'utilisateur et récupération de son identifiant
        $userId = $this->requireLogin();

        // Génération du token CSRF pour le formuulaire
        $this->generateCsrfToken();

        // Affichage de la vue
        require __DIR__ . '/../../views/add-book.php';
    }

    // Méthode pour le traitement du formulaire d'ajout de livre dans la bibliothèque personnelle
    public function storeBook(): void
    {
        // Vérification de la connexion de l'utilisateur et récupération de son identifiant
        $userId = $this->requireLogin();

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
        try {
            $imageUploader = new ImageUploader();
            $fileName = $imageUploader->upload($_FILES['image'] ?? [], 'books');
        } catch (RuntimeException | InvalidArgumentException $e) {
            http_response_code(400);
            exit($e->getMessage());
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
            try {$imageUploader->delete($fileName, 'books');
            } catch (Throwable $cleanupError) {
                error_log($cleanupError);
            }
            error_log($e);
            http_response_code(500);
            exit('Une erreur est survenue lors de l\'ajout du livre');
        }

        // Redirection vers la page de profil
        header('Location: index.php?action=profile');
        exit;
    }

    // Méthode pour l'affichage du formulaire d'édition des informations d'un livre dans la bibliothèque personnelle
    public function editBook(): void
    {
        // Vérification de la connexion
        $userId = $this->requireLogin();

        // Récupération et validation de l'identifiant du livre
        $bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($bookId === false 
            || $bookId === null 
            || $bookId <= 0) {
                http_response_code(400);
                exit('Identifiant du livre invalide.');
            }

            // Récupération du livre
            $bookRepository = new BookRepository();
            $book = $bookRepository->findById($bookId);
            if ($book === null) {
                http_response_code(404);
                exit('Livre introuvable');
            }

            // Vérification du propriétaire
            if ($book->getUserId() !== $userId) {
                http_response_code(403);
                exit('Vous ne pouvez pas modifier ce livre');
            }

            // Affichage du formulaire
            require __DIR__ . '/../../views/add-book.php';
    }

    // Méthode pour le traitement du formulaire en cas d'édition
    public function updateBook(): void
    {
        // Vérification de la connexion
        $userId = $this->requireLogin();

        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération et validation de l'identifiant du livre
        $bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

        if (!$bookId
            || $bookId <= 0) {
                http_response_code(400);
                exit('Identifiant du livre non-valide.');
        }
        
        // Récupération du livre en BDD
        $bookRepository = new BookRepository();
        $book = $bookRepository->findById($bookId);
        if ($book === null) {
            http_response_code(404);
            exit('Livre introuvable.');
        }

        // Vérification du propriétaire
        if ($book->getUserId() !== $userId) {
            http_response_code(403);
            exit('Vous ne pouvez pas modifier ce livre');
        }

        // Récupération des données du formulaire
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? '';

        // Validation des champs
        $allowedStatuses = ['disponible', 'indisponible', 'me_contacter'];

        if ($title === '' 
            || mb_strlen($title) > 255 
            || $author === '' 
            || mb_strlen($author) > 150 
            || mb_strlen($description) < 7 
            || !in_array($status, $allowedStatuses, true)) {
                http_response_code(400);
                exit('Les informations du livre sont invalides.');
        }

        // Conservation de la couverture actuelle par défaut
        $oldImage = $book->getImage();
        $fileName = $oldImage;
        $newImageUploaded = false;

        $imageUploader = new ImageUploader();

        // Vérification de la présence d'une nouvelle couverture
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $fileName = $imageUploader->upload($_FILES['image'], 'books');
                $newImageUploaded = true;
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                exit($e->getMessage());
            } catch (RuntimeException $e) {
                error_log($e);
                http_response_code(400);
                exit('Impossible de traiter cette image.');
            }
        }

        // MAJ des propriétés du livre
        $book->setTitle($title);
        $book->setAuthor($author);
        $book->setDescription($description);
        $book->setStatus($status);
        $book->setImage($fileName);

        // Enregistrement des modifications en BDD
        try {
            $updated = $bookRepository->update($book, $userId);
            if (!$updated) {
                throw new RuntimeException('Echec de la mise à jour du livre.');
                }
            } catch (Throwable $e) {
            // Suppression de la nouvelle image si la BDD échoue
            if ($newImageUploaded) {
                $imageUploader->delete($fileName, 'books');
            }
            error_log($e);
            http_response_code(500);
            exit('Impossible de mettre à jour ce livre.');
            }

            // Suppression de l'ancienne photo du livre après succès
            if ($newImageUploaded && !empty($oldImage) && !str_starts_with($oldImage, 'book_')) {
                $imageUploader->delete($oldImage, 'books');
            }

            // Retour à la page de profil
            header('Location: index.php?action=profile');
            exit;
    }

    // Méthode pour la suppression d'un livre dans la bibliothèque personnelle
    public function deleteBook(): void
    {
        // Vérification de la connexion de l'utilisateur et récupération de son identifiant
        $userId = $this->requireLogin();

        // Vérification de la méthode HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=profile');
            exit;
        }

        // Vérification du token CSRF
        $this->verifyCsrfToken();

        // Récupération des identifiants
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
}