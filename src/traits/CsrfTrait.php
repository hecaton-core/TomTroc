<?php

// Trait relatif à la gestion des tokens CSRF
// (Note - CSRF : Cross-Site Request Forgery, type d'attaque poussant un utilisateur
// déjà connecté à effectuer une action sur le site sans son consentement)
trait CsrfTrait
{
    // vérification de validité d'un token
    protected function verifyCsrfToken(): void
    {
        $token = $_POST['csrf_token'] ?? '';

        if (empty($_SESSION['csrf_token'])
            || !is_string($token)
            || !hash_equals($_SESSION['csrf_token'], $token)) {
                http_response_code(403);
                exit('Requête non-autorisée.');
            }
    }

    // Génération de jeton CSRF si inexistant
    protected function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // Renouvellement du jeton CSRF
    protected function renewCsrfToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }        
}