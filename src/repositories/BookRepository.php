<?php

// Classe dédiée aux interactions avec la table books

Class BookRepository
{
    use DatabaseTrait;

    // Récupération de tous les livres et du pseudo de leurs propriétaires
    public function findAll(): array
    {
        $sql = "SELECT books.*, users.pseudo FROM books INNER JOIN users ON books.user_id = users.id ORDER BY books.created_at DESC, books.id DESC";
        $statement = $this->pdo->query($sql);
        $rows = $statement->fetchAll();

        $books = [];

        foreach ($rows as $row) {
            $books[] = $this->hydrateBook($row);
        }

        return $books;
    }

    // Hydratation d'un objet Book à partir des données SQL
    private function hydrateBook(array $row): Book
    {
        $book = new Book();

        $book->setId($row['id']);
        $book->setTitle($row['title']);
        $book->setAuthor($row['author']);
        $book->setImage($row['image']);
        $book->setDescription($row['description']);
        $book->setStatus($row['status']);
        $book->setUserId((int) $row['user_id']);
        $book->setPseudo($row['pseudo']);
        $book->setCreatedAt($row['created_at'] ?? null);

        return $book;
    }

    // Recherche de livres par titre ou auteur (via la barre de recherche du catalogue)
    public function search(string $search): array
    {
        $sql = "SELECT books.*, users.pseudo FROM books INNER JOIN users ON books.user_id = users.id WHERE books.title  
        LIKE :title OR books.author LIKE :author ORDER BY books.created_at DESC, books.id DESC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            'title' => '%' . $search . '%',
            'author' => '%' . $search . '%']);

        $rows = $statement->fetchAll();
        $books = [];

        foreach ($rows as $row) {
            $books[] = $this->hydrateBook($row);
        }

        return $books;
    }

    // Récupération d'un livre par son identifiant
    public function findById(int $id): ?Book
    {
        $sql = "SELECT books.*, users.pseudo FROM books INNER JOIN users ON books.user_id = users.id WHERE books.id = :id";
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        if (!$row) {
            return null;
        }

        return $this->hydrateBook($row);
    }

    // Récupération des quatre derniers livres  ajoutés
    public function findLatest(): array
    {
        $sql = "SELECT books.*, users.pseudo FROM books INNER JOIN users ON books.user_id = users.id ORDER BY books.created_at DESC, 
        books.id DESC LIMIT 4";
        $statement = $this->pdo->query($sql);
        $rows = $statement->fetchAll();

        $books = [];

        foreach ($rows as $row) {
            $books[] = $this->hydrateBook($row);
        }

        return $books;
    }

    // Récupération des livres appartenant à un utilisateur spécifique
    public function findByUserId(int $userId): array
    {
        $sql = "SELECT books.*, users.pseudo FROM books INNER JOIN users ON books.user_id = users.id 
        WHERE books.user_id = :user_id ORDER BY books.created_at DESC";
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['user_id' => $userId]);
        $rows =$statement->fetchAll();

        $books = [];

        foreach ($rows as $row) {
            $books[] = $this->hydrateBook($row);
        }

        return $books;
    }

    // Ajout d'un nouveau livre dans la bibliothèque d'un utilisateur
    public function add(Book $book): int
    {
        $sql = "INSERT INTO books (title, author, image, description, status, user_id) 
        VALUES (:title, :author, :image, :description, :status, :user_id)";

        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'image' => $book->getImage(),
            'description' => $book->getDescription(),
            'status' => $book->getStatus(),
            'user_id' => $book->getUserId()
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // Mise à jour d'un livre existant en bibliothèque utilisateur
    public function update(Book $book, int $userId): bool
    {
        $sql = "UPDATE books 
            SET title = :title,
            author = :author,
            description = :description,
            status = :status,
            image = :image
            WHERE id = :id AND user_id = :user_id";

        $statement = $this->pdo->prepare($sql);

        return $statement->execute([
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'description' => $book->getDescription(),
            'status' => $book->getStatus(),
            'image' => $book->getImage(),
            'id' => $book->getId(),
            'user_id' => $userId
        ]);
    }

    // Suppression d'un livre appartenant à l'utilisateur connecté (gestion de bibliothèque perso.)
    public function delete(int $bookId, int $userId): bool
    {
        $sql = "DELETE FROM books WHERE id = :bookId AND user_id = :userId";
        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            'bookId' => $bookId,
            'userId' => $userId
            ]);
        
        return $statement->rowCount() === 1;
    }
};