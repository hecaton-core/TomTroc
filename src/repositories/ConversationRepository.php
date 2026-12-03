<?php

// Classe dédiée aux interactions avec la table conversations

Class ConversationRepository
{
    use DatabaseTrait;

    // Hydratation d'un objet Converastion à partir de données SQL
    private function hydrateConversation(array $row): Conversation
    {
        $conversation = new Conversation();

        $conversation->setId((int) $row['id']);
        $conversation->setUser1Id((int) $row['user1_id']);
        $conversation->setUser2Id((int) $row['user2_id']);

        return $conversation;
    }

    // Méthode pour la recherche par identifiant de conversation
    public function findById(int $conversationId, int $userId): ?Conversation
    {
        $sql = "SELECT * FROM conversations WHERE id = :conversation_id 
        AND (user1_id = :user_id1 OR user2_id = :user_id2) LIMIT 1";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'conversation_id' => $conversationId,
            'user_id1' => $userId,
            'user_id2' => $userId
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrateConversation($row);
    }

    // Méthode pour la recherche par couple d'utilisateurs
    public function findByUsers(int $user1Id, int $user2Id): ?Conversation
    {
        $sql = "SELECT * FROM conversations WHERE (user1_id = :user1a AND user2_id = :user2a)
            OR (user1_id = :user2b AND user2_id = :user1b) LIMIT 1";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'user1a' => $user1Id,
            'user2a' => $user2Id,
            'user2b' => $user2Id,
            'user1b' => $user1Id
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrateConversation($row);
    }

    // Méthode qui restitue toutes les conversations d'un utilisateur
    public function findByUserId(int $userId): array
    {
        $sql = "SELECT * FROM conversations WHERE user1_id = :user1_id OR user2_id = :user2_id";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'user1_id' => $userId,
            'user2_id' => $userId
        ]);

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $conversations = [];
        foreach ($rows as $row) {
            $conversations[] = $this->hydrateConversation($row);
        }

        return $conversations;
    }

    // Méthode qui recherche ou créée une conversation entre deux utilisateurs
    public function findOrCreate(int $user1Id, int $user2Id): Conversation
    {   
        // Normalisation de l'ordre des participants
        if ($user1Id === $user2Id) {
            throw new InvalidArgumentException('Impossible de créer une conversation avec soi-même.');
        }

        [$user1Id, $user2Id] = [
            min($user1Id, $user2Id),
            max($user1Id, $user2Id)
        ];

        // Vérification de l'existence d'une conversation antérieure
        $conversation = $this->findByUsers($user1Id, $user2Id);
        if ($conversation !== null) {
            return $conversation;
        }

        // Création d'une nouvelle conversation
        $sql = "INSERT INTO conversations (user1_id, user2_id) VALUES (:user1_id, :user2_id)";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'user1_id' => $user1Id,
            'user2_id' => $user2Id
        ]);

        // Récupération de l'identifiant généré
        $conversationId = (int) $this->pdo->lastInsertId();

        // Construction de l'objet Conversation
        $conversation = new Conversation();
        $conversation->setId($conversationId);
        $conversation->setUser1Id($user1Id);
        $conversation->setUser2Id($user2Id);

        return $conversation;
    }
}