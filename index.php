<?php

// Initialisation de la session utilisateur
session_start();

// Chargement de l'autoloader
require_once __DIR__ . '/config/autoload.php';

// Récupération de l'action demandée en requête HTTP
$action = $_GET['action'] ?? 'home';

// Initialisation du compteur de messages non-lus, accessible aux vues
$GLOBALS['unreadCount'] = 0;
if (!empty($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];

$messageRepository = new MessageRepository();
$GLOBALS['unreadCount'] = $messageRepository->countUnreadByUserId($userId);
}

//Routage vers les différentes pages
switch ($action) {
    case 'home':
        $controller = new HomeController();
        $controller->index();
        break;

    case 'catalog':
        $controller = new BookController();
        $controller->catalog();
        break;

    case 'book':
        $controller = new BookController();
        $controller->book();
        break;

    case 'register':
        $controller = new UserController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
        break;

    case 'login':
        $controller = new UserController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->login();
        } else {
            $controller->showLogin();
        }
        break;

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non-autorisée.');
        }
        $controller = new UserController();
        $controller->logout();
        break;

    case 'profile':
        $controller = new UserController();
        $controller->profile();
        break;

    case 'updateProfile':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non-autorisée.');
        }
        $controller = new UserController();
        $controller->updateProfile();
        break;

    case 'updateAvatar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non-autorisée.');
        }
        $controller = new UserController();
        $controller->updateAvatar();
        break;

    case 'publicProfile':
        $controller = new UserController();
        $controller->publicProfile();
        break;

    case 'addBook':
        $controller = new BookController();
        $controller->addBook();
        break;

    case 'storeBook':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non-autorisée.');
        }
        $controller = new BookController();
        $controller->storeBook();
        break;

    case 'editBook':
        $controller = new BookController();
        $controller->editBook();
        break;

    case 'updateBook':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non-autorisée.');
        }
        $controller = new BookController();
        $controller->updateBook();
        break;

    case 'deleteBook':
        $controller = new BookController();
        $controller->deleteBook();
        break;

    case 'messagerie':
        $controller = new MessageController();
        $controller->index();
        break;

    case 'sendMessage':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non-autorisée.');
        }
        $controller = new MessageController();
        $controller->sendMessage();
        break;

    default:
        http_response_code(404);
        require __DIR__ . '/views/404.php';
        break;
}