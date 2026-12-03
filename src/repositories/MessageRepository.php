<?php

// Classe dédiée aux interactions avec la table messages

Class MessageRepository
{
    use DatabaseTrait;

    // Hydratation d'un objet Message à partir de données SQL
    private function hydrateMessage(array $row): Message
    {
        $message = new Message();

        $message->setId((int) $row['id']);
        $message->setConversationId((int) $row['conversation_id']);
        $message->setSenderId((int) $row['sender_id']);
        $message->setContent((string) $row['content']);
        $message->setDateCreated((string) $row['created_at']);
        $message->setIsRead((bool) $row['is_read']);

        return $message;
    }

    // Méthode pour rechercher tous les messages d'une conversation
    public function findByConversationId(int $conversationId): array
    {
        $sql = "SELECT * FROM messages WHERE conversation_id = :conversation_id ORDER BY created_at ASC, id ASC";
        $statement =$this->pdo->prepare($sql);

        $statement->execute([
            'conversation_id' => $conversationId
        ]);

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $messages = [];
        foreach ($rows as $row) {
            $messages[] = $this->hydrateMessage($row);
        }

        return $messages;
    }

    // Méthode pour rechercher le dernier message d'une conversation (utile pour preview)
    public function findLastByConversationId(int $conversationId): ?Message
    {
        $sql = "SELECT * FROM messages WHERE conversation_id = :conversation_id ORDER BY created_at DESC, id DESC LIMIT 1";
        $statement = $this->pdo->prepare($sql);

        $statement->execute(['conversation_id' => $conversationId]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrateMessage($row);
    }

    // Méthode pour l'enregistrement d'un nouveau message en BDD
    public function save(Message $message): void
    {
        $sql = "INSERT INTO messages (conversation_id, sender_id, content) VALUES (:conversation_id, :sender_id, :content)";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'conversation_id' => $message->getConversationId(),
            'sender_id' => $message->getSenderId(),
            'content' => $message->getContent()
        ]);
    }

    // Méthode retournant le nombre de messages non-lus d'un utilisateur (utile pour le header)
    public function countUnreadByUserId(int $userId): int
    {
        $sql = "SELECT COUNT (*) FROM messages AS m INNER JOIN conversations AS c ON m.conversation_id = c.id 
            WHERE (c.user1_id = :user_id1 OR c.user2_id = :user_id2) AND m.sender_id != :sender_id AND m.is_read = 0";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'user_id1' => $userId,
            'user_id2' => $userId,
            'sender_id' => $userId
        ]);

        return (int) $statement->fetchColumn();
    }

    // Méthode pour marquer comme lus les messages reçus dans une conversations
    public function markAsRead(int $conversationId, int $userId): void
    {
        $sql = "UPDATE messages SET is_read = 1 WHERE conversation_id = :conversation_id
            AND sender_id != :sender_id AND is_read = 0";
        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $userId
        ]);
    }
}