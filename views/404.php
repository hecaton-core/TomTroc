<?php
// Page affichée lorsqu'une ressource est introuvable
http_response_code(404);
?>

<?php require __DIR__ . '/partials/header.php'; ?>

<main class="error-page">
    <h1>404 — Page introuvable</h1>
    <p>Oups ! La page que vous recherchez n'existe pas ou n'est plus disponible.</p>
    <a href="index.php?action=home" class="error-home-link">Retour à l'accueil</a>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>