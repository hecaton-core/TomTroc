<?php

// Classe responsable des opérations de la page d'accueil
class HomeController
{
    // Fonction d'affichage de l'accueil/index et appelant dynamiquement les 4 derniers 
    // livres ajoutés pour la section "derniers livres ajoutés"
    public function index(): void
    {
        $bookRepository = new BookRepository();
        $books = $bookRepository->findLatest();
        require __DIR__ . '/../../views/home.php';
    }
}