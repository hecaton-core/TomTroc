<?php
// Vérifie qu'un utilisateur est connecté
trait AuthTrait
{
    protected function requireLogin(): int
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        return (int) $_SESSION['user_id'];
    }
}