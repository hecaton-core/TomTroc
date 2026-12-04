<?php

// Classe dédiée à la gestion de la mesagerie
class MessageController
{
    use AuthTrait, CsrfTrait;

    // Affichage de la page de messagerie
    public function index(): void
    {
        // Vérification de la connexion et récupération de l'ID
        $userId = $this->requireLogin();

        // Récupération des conversation de l'utilisateur
        $conversationRepository = new ConversationRepository();
        $userRepository = new UserRepository();
        $messageRepository = new MessageRepository();

        $conversations = $conversationRepository->findByUserId($userId);

        // Préparation de la liste des interlocuteurs pour la vue
        $interlocuteurs = [];

        foreach ($conversations as $conversation) {
            //Identifiant de l'autre participant
            $otherUserId = $conversation->getOtherUserId($userId);

            //Récupération de son profil
            $otherUser =$userRepository->findById($otherUserId);

            if ($otherUser !== null) {
                $lastMessage = $messageRepository->findLastByConversationId($conversation->getId());

                $interlocuteurs[$conversation->getId()] = [
                    'user' => $otherUser,
                    'lastMessage' => $lastMessage
                    ];
            }
        }

        // Destinataire éventuel transmis depuis une fiche de livre
        $recipient = null;
        $conversation = null;
        $messages = [];

        $recipientId = filter_input(INPUT_GET, 'userId', FILTER_VALIDATE_INT);

        if ($recipientId !== null && $recipientId !== false) {
            // Empêche de s'envoyer un message à soi-même
            if ($recipientId === $userId) {
                http_response_code(400);
                exit('Vous ne pouvez pas vous envoyer un message.');
            }

            // Récupération du profil du destinataire
            $recipient = $userRepository->findById($recipientId);
            if ($recipient === null) {
                http_response_code(404);
                require __DIR__ . '/../../views/404.php';
                return;
            }

            // Retrouver une conversation existante
            $conversation = $conversationRepository->findByUsers($userId, $recipientId);

            if ($conversation !== null) {
                // Récupération des messages de la conversation
                $messages = $messageRepository->findByConversationId($conversation->getId());
            }

            // Marquer comme lus les messages reçus
            $messageRepository->markAsRead($conversation->getId(), $userId);
        }

        // Affichage de la vue messagerie
        require __DIR__ . '/../../views/message.php';
    }

    // Procédure d'envoi de message
    public function sendMessage(): void
    {
        // Vérification de l'utilisateur connecté
        $userId = $this->requireLogin();

        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération des données du formulaire (le message)
        $recipientId = filter_input(INPUT_POST, 'recipient_id', FILTER_VALIDATE_INT);

        $content = trim($_POST['content'] ?? '');

        // Vérification du destinataire
        if ($recipientId === false
            || $recipientId === null
            || $recipientId <= 0) {
                http_response_code(400);
                exit('Destinataire invalide.');
            }

        // Interdiction de s'envoyer un message à soi-même
        if ($recipientId === $userId) {
             http_response_code(400);
            exit('Vous ne pouvez pas vous envoyer un message.');
            }

        // Vérification du contenu
        if ($content === ''
            || mb_strlen($content) > 5000) {
                http_response_code(400);
                exit('Le message doit contenir entre 1 et 5000 caractères.');
            }
        
        // Vérification de l'existence du destinataire
        $userRepository = new UserRepository();

        $recipient = $userRepository->findById($recipientId);

        if ($recipient === null) {
            http_response_code(400);
            exit('Destinataire introuvable.');
            }

        // Récupération ou création de la conversation
        $conversationRepository = new ConversationRepository();

        $conversation = $conversationRepository->findOrCreate($userId, $recipientId);
        $conversationId = $conversation->getId();

        // Création de l'objet Message
        $message = new Message();

        $message->setConversationId($conversationId);
        $message->setSenderId($userId);
        $message->setContent($content);

        // Enregistrement du message en BDD
        $messageRepository = new MessageRepository();
        $messageRepository->save($message);

        // Redirection vers la conversation
        header('Location: index.php?action=messagerie&userId=' . $recipientId);
        exit;
    }
}