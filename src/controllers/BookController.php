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