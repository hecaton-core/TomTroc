<?php require __DIR__ . '/partials/header.php';
$isEditing = isset($book); ?>

<section class="book-form-page">

    <a href="index.php?action=profile" class="book-form-back">← retour</a>
    <h1><?=  $isEditing ? 'Modifier les informations' : 'Ajouter un nouveau livre' ?></h1>
    <form
        action="index.php?action=<?= $isEditing ? 'updateBook' : 'storeBook'?>"
        method="POST"
        enctype="multipart/form-data"
        class="book-form">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($isEditing): ?>
                <input
                    type="hidden"
                    name="book_id"
                    value="<?=  (int) $book->getId() ?>">
            <?php endif ?>

        <!-- Colonne gauche : couverture -->
        <div class="book-form-cover">
            <label for="image">Photo</label>
            <img
                src="<?=  htmlspecialchars($isEditing ? $book->getImagePath() : 'assets/images/book_placeholder.png', ENT_QUOTES, 'UTF-8') ?>"
                alt="Couverture par défaut"
                class="book-form-preview"
                id="book-preview">
            <input
                type="file"
                id="image"
                name="image"
                class="book-form-file-input"
                accept="image/jpeg,image/png,image/webp">
            <label for="image" class="book-form-file-link">Modifier la photo</label>
        </div>

        <!-- Colonne droite : informations -->
        <div class="book-form-fields">
            <div class="book-form-field">
                <label for="title">Titre</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="255"
                    value="<?=  htmlspecialchars($isEditing ? $book->getTitle() : '', ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>
            <div class="book-form-field">
                <label for="author">Auteur</label>
                <input
                    type="text"
                    id="author"
                    name="author"
                    maxlength="150"
                    value="<?=  htmlspecialchars($isEditing ? $book->getAuthor() : '', ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>
            <div class="book-form-field">
                <label for="description">Commentaire</label>
                <textarea
                    id="description"
                    name="description"
                    rows="8"
                    minlength="7"
                    required><?= htmlspecialchars($isEditing ? $book->getDescription() : '', ENT_QUOTES, 'UTF-8') ?>
                </textarea>
            </div>
            <div class="book-form-field">
                <label for="status">Disponibilité</label>
                <select id="status" name="status" required>
                    <option value="disponible"<?= $isEditing && $book->getStatus() === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                    <option value="indisponible"<?= $isEditing && $book->getStatus() === 'indisponible' ? 'selected' : '' ?>>Indisponible</option>
                    <option value="me_contacter"<?= $isEditing && $book->getStatus() === 'me_contacter' ? 'selected' : '' ?>>Me contacter</option>
                </select>
            </div>
            <button type="submit" class="book-form-submit">
                Valider
            </button>
        </div>
    </form>
</section>

<script src="assets/js/book-preview.js" defer></script>
<?php require __DIR__ . '/partials/footer.php'; ?>