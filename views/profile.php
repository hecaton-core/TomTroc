<?php require __DIR__ . '/partials/header.php'; ?>

<main class="profile-page">
    <div class="profile-container">

        <h1>Mon compte</h1>

        <section class="profile-cards">
            <div class="profile-card profile-summary">
                <div class="profile-avatar">
                    <img src="assets/images/default_avatar.png" alt="Photo de profil">
                    <a href="#" class="profile-edit-photo">
                        modifier
                    </a>
                </div>
                <hr class="profile-separator">
                <div class="profile-identity">
                    <h2>
                        <?= htmlspecialchars($user->getPseudo()) ?>
                    </h2>
                    <p class="profile-membership">
                        Membre depuis 1 an
                    </p>
                    <div class="profile-book-count">
                        <span class="profile-book-label">
                            BIBLIOTHÈQUE
                        </span>
                        <p class="profile-book-total">
                            <img src="assets/images/profile_bookcount.svg" alt="" aria-hidden="true">
                            <span>4 livres</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="profile-card profile-information">
                <h2>Vos informations personnelles</h2>
                <form action="" method="POST" class="profile-form">

                    <div class="profile-form-group">
                        <label for="email">Adresse email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="profile-input"
                            value="<?= htmlspecialchars($user->getEmail()) ?>"
                            required>
                    </div>
                    <div class="profile-form-group">
                        <label for="password">Mot de passe</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="profile-input"
                            placeholder="••••••••••"
                            autocomplete="new-password">
                        <small class="profile-password-hint">Laisser vide pour conserver le mot de passe actuel.</small> 
                    </div>
                    <div class="profile-form-group">
                        <label for="pseudo">Pseudo</label>
                        <input
                            type="text"
                            id="pseudo"
                            name="pseudo"
                            class="profile-input"
                            value="<?= htmlspecialchars($user->getPseudo()) ?>"
                            required>
                    </div>
                    <button type="submit" class="profile-save-button">Enregistrer</button>
                </form>
            </div>
        </section>

        <section class="profile-library">
            <?php if (empty($books)): ?>
                <p>Vous n'avez pas encore ajouté de livres.</p>
            <?php else: ?>
                <table class="library-table">
                    <thead>
                        <tr>
                            <th>PHOTO</th>
                            <th>TITRE</th>
                            <th>AUTEUR</th>
                            <th>DESCRIPTION</th>
                            <th>DISPONIBILITE</th>
                            <th>ACTION</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td>
                                    <img class="library-book-cover" src="assets/images/<?= htmlspecialchars($book->getImage()) ?>" alt="Couverture du livre" width="70">
                                </td>
                                <td><?= htmlspecialchars($book->getTitle()) ?></td>
                                <td><?= htmlspecialchars($book->getAuthor()) ?></td>
                                <td><?= htmlspecialchars($book->getDescription()) ?></td>
                                <td>
                                    <?php if ($book->getStatus() === 'disponible'): ?>
                                        <img src="assets/images/book_status_available.svg" alt="Disponible">
                                    <?php else: ?>
                                        <img src="assets/images/book_status_unavailable.svg" alt="Indisponible">
                                    <?php endif; ?>
                                </td>
                                <td class="library-actions">
                                    <a href="#" class="library-edit">Éditer</a>
                                    <form action="index.php?action=deleteBook" method="POST"
                                    onsubmit="return confirm('Voulez-vous vraiment supprimer ce livre ?');">
                                        <input type="hidden" name="book_id" value="<?= (int) $book->getId() ?>">
                                        <input type="hidden" name="csrf_token" value="<?=  htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="library-delete">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>