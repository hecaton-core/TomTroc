<?php

// Classe dédiée à la gestion des utilisateurs
class UserController
{
    use AuthTrait, CsrfTrait;

    // Affichage de la page d'inscription
    public function showRegister(): void
    {
        // Génération du jeton CSRF si inexistant
        $this->generateCsrfToken();

        // Initialisation des variables du formulaire d'inscription
        $errors = [];
        $pseudo = '';
        $email = '';

        require __DIR__ . '/../../views/register.php';
    }

    // Traitement du formulaire d'inscription
    public function register(): void
    {
        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération des données du formulaire
        $pseudo = trim((string) filter_input(INPUT_POST, 'pseudo'));
        $email = trim((string) filter_input(INPUT_POST, 'email'));
        $password = (string) filter_input(INPUT_POST, 'password');

        $errors = [];

        // Validation du pseudo
        if (mb_strlen($pseudo) < 3
            || mb_strlen($pseudo) > 50) {
                $errors[] = 'Le pseudo doit contenir entre 3 et 50 caractères.';
            }

        // Validation de l'adresse email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 255) {
                $errors[] = "L'adresse email est invalide.";    
            }

        // Validation du mot de passe
        if (mb_strlen($password) < 10
            || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule et un chiffre.';
            }

        // Vérification de la compatibilité avec bcrypt
        if (strlen($password) > 72
            || str_contains($password, "\0")) {
                $errors[] = 'Le mot de passe dépasse la longueur autorisée ou contient un caractère interdit.';
            }

        // Vérification de la disponibilité du pseudo et de l'email
        $userRepository = new UserRepository();
        if (empty($errors)) {
            if ($userRepository->findByPseudo($pseudo)!== null) {
                $errors[] = 'Ce pseudo est déjà utilisé.';
            }

            if ($userRepository->findByEmail($email) !== null) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        // Réaffichage du formulaire d'inscription en cas d'erreur
        if (!empty($errors)) {
            require __DIR__ . '/../../views/register.php';
            return;
        }

        // Création du nouvel objet User
        $user = new User();

        $user->setPseudo($pseudo);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));

        // Enregistrement du nouvel utilisateur en BDD
        try {
            $userId = $userRepository->create($user);
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $errors[] = 'Impossible de créer le compte. Veuillez réessayer.';

            require __DIR__ . '/../../views/register.php';
            return;
        }

        // Connexion automatique du nouvel utilisateur
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;

        // Renouvellement du jeton CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Redirection après inscription
        header('Location: index.php?action=home');
        exit;
    }

    // Affichage de la page de connexion
    public function showLogin(): void
    {
        // Génération du jeton CSRF si inexistant
        $this->generateCsrfToken();

        // Initialisation des variables du formulaire de connexion
        $errors = [];
        $email = '';

        require __DIR__ . '/../../views/login.php';
    }

    // Traitement du formulaire de connexion
    public function login(): void
    {
        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération des données du formulaire
        $email = trim((string) filter_input(INPUT_POST, 'email'));
        $password = (string) filter_input(INPUT_POST, 'password');

        $errors = [];

        // Validation des données
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 255
            || $password === ''
            || strlen($password) > 72
            || str_contains($password, "\0")) {
                $errors[] = 'Identifiants incorrects.';
            }

        // Recherche et authentification de l'utilisateur
        if (empty($errors)) {
            $userRepository = new UserRepository();
            $user = $userRepository->findByEmail($email);

            if ($user === null
            || !password_verify($password, $user->getPassword())) {
                $errors[] = 'Identifiants incorrects.';
            }
        }

        // Réaffichage du formulaire en cas d'erreur
        if (!empty($errors)) {
            require __DIR__ . '/../../views/login.php';
            return;
        }

        // Connexion de l'utilisateur
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();

        // Renouvellement du jeton CSRF
        $this->renewCsrfToken();

        // Redirection après connexion réussie
        header('Location: index.php?action=home');
        exit;
    }

    // Déconnexion de l'utilisateur
    public function logout(): void
    {
        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Suppression de l'identifiant utilisateur en session
        unset($_SESSION['user_id']);

        // Renouvellement de l'identifiant de session
        session_regenerate_id(true);

        // Renouvellement du jeton CSRF
        $this->renewCsrfToken();

        // Redirection vers l'accueil
        header('Location: index.php?action=home');
        exit;
    }

    // Affichage du profil (privé) de l'utilisateur connecté
    public function profile(): void
    {
        // Vérification de la connexion de l'utilisateur et récupération de son identifiant
        $userId = $this->requireLogin();

        // Récupération de l'utilisateur connecté
        $userRepository = new UserRepository();
        $user = $userRepository->findById($userId);

        // Si l'utilisateur n'existe plus en BDD
        if ($user === null) {
            unset($_SESSION['user_id']);
            header('Location: index.php?action=login');
            exit;
        }

        // Récupération des livres de l'utilisateur pour affichage de sa bibliothèque personnelle
        $bookRepository = new BookRepository();
        $books = $bookRepository->findByUserId($userId);

        // Génération du jeton CSRF si inexistant
        $this->generateCsrfToken();

        // Affichage de la vue
        require __DIR__ . '/../../views/profile.php';
    }

    // Traitement du formulaire de modification d'infos personnelles
    public function updateProfile(): void
    {
        // Vérification de la connexion de l'utilisateur et récupération de son identifiant
        $userId = $this->requireLogin();

        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération des données du formulaire
        $email = $_POST['email'] ?? '';
        $pseudo = $_POST['pseudo'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';

        // Vérification des types de données
        if (!is_string($email)
            || !is_string($pseudo)
            || !is_string($password)
            || !is_string($passwordConfirmation)) {
                http_response_code(400);
                exit('Données invalides.');
            }

        // Suppression des espaces inutiles
        $email = trim($email);
        $pseudo = trim($pseudo);

        // Vérification des champs obligatoires et de l'email
        // (password pas concerné, car si laissé vide = conservation du MDT actuel)
        if ($email === '' 
        || $pseudo === '' 
        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            exit('Email ou pseudo invalide.');
        }

        // Vérification de l'unicité de l'email et du pseudo
        $userRepository = new UserRepository();

        $existingEmail = $userRepository->findByEmail($email);
        $existingPseudo = $userRepository->findByPseudo($pseudo);

        // Si email déjà utilisé par un autre utilisateur :
        if ($existingEmail !== null && $existingEmail->getId() !== $userId) {
            http_response_code(409);
            exit('Cette adresse e-mail est déjà utilisée.');
        }

        // Si pseudo déjà utilisé par un autre utilisateur :
        if ($existingPseudo !== null && $existingPseudo->getId() !== $userId) {
            http_response_code(409);
            exit('Ce pseudo est déjà utilisé.');
        }

        // Récupération de l'utilisateur actuel
        $user = $userRepository->findById($userId);
        if ($user === null) {
            http_response_code(404);
            exit('Utilisateur introuvable.');
        }

        // Vérification de la confirmation du nouveau mot de passe
        if ($password !== '' && !hash_equals($password, $passwordConfirmation)) {
            http_response_code(400);
            exit('Les mots de passe ne correspondent pas.');
        }

        // Modification des informations
        $user->setEmail($email);
        $user->setPseudo($pseudo);

        // Modification facultative du mot de passe
        if ($password !== '') {
            $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        }

        // Enregistrement des modifications
        if (!$userRepository->update($user)) {
            http_response_code(500);
            exit('Erreur lors de la mise à jour du profil.');
        }

        // Redirection vers le profil après modification réussie
        header('Location: index.php?action=profile');
        exit;
    }

    // Traitement du changement d'avatar
    public function updateAvatar(): void
    {
        // Vérification de l'utilisateur connecté
        $userId = $this->requireLogin();

        // Vérification du jeton CSRF
        $this->verifyCsrfToken();

        // Récupération de l'ancien avatar
        $userRepository = new UserRepository();
        $user = $userRepository->findById($userId);

        if ($user === null) {
            http_response_code(404);
            exit('Utilisateur introuvable.');
        }

        $oldAvatar = $user->getProfilePicture();

        // Enregistrement du nouvel avatar
        $imageUploader = new ImageUploader();
        try {
            $fileName = $imageUploader->upload($_FILES['avatar'] ?? [], 'avatars');
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            exit($e->getMessage());
        } catch (RuntimeException $e) {
            http_response_code(400);
            exit($e->getMessage());
        }

        try {
            $updated = $userRepository->updateAvatar($userId, $fileName);
            if (!$updated) {
                throw new RuntimeException('Echec de la mise à jour de l\'avatar.');
            }
        } catch (Throwable $e) {
            // Si la BDD échoue, on supprime la nouvelle image
            try {
                $imageUploader->delete($fileName, 'avatars');
            } catch (Throwable $cleanupError) {
                error_log($cleanupError);
            }

            error_log($e);
            http_response_code(500);
            exit('Impossible de mettre à jour votre avatar.');
        }

        // Suppression de l'ancien avatar (après mise à jour réussie)
        if (!empty($oldAvatar) && $oldAvatar !== $fileName) {
            try {
            $imageUploader->delete($oldAvatar, 'avatars');
            } catch (Throwable $e) {
                error_log($e);
            }
        }

        // Retour au profil
        header('Location: index.php?action=profile');
        exit;
    }

    // Affichage du profil (public) d'un utilisateur
    public function publicProfile(): void
    {
        //Récupération de l'Id utilisateur via $_GET valide
        $userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($userId === false
        || $userId === null
        || $userId <= 0) {
            http_response_code(404);
            exit('Identifiant utilisateur invalide.');
        }

        // Recherche de l'utilisateur correspondant
        $userRepository = new UserRepository();
        $user = $userRepository->findById($userId);

        // Si l'utilisateur n'existe pas
        if ($user === null) {
            http_response_code(404);
            exit('Utilisateur introuvable');
        }

        // Récupération de la bibliothèque personnelle de l'utilisateur
        $bookRepository = new BookRepository();
        $books = $bookRepository->findByUserId($userId);

        // Affichage de la vue
        require __DIR__ . '/../../views/public-profile.php';
    }
}