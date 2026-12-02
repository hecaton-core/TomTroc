<?php require __DIR__ . '/partials/header.php'; ?>

<main class="profile-page">
    <div class="profile-container">
        <h1>Mon compte</h1>

        <section class="profile-cards">
            <div class="profile-card profile-summary">
                <?php
                $picture = $user->getProfilePicture();
                $avatarPath = $picture
                    ? 'uploads/avatars/' . rawurlencode($picture)
                    : 'assets/images/default_avatar.png';
                ?>
                <div class="profile-avatar">
                    <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Photo de profil de <?= htmlspecialchars($user->getPseudo(), ENT_QUOTES, 'UTF-8') ?>">
                            <form
                                action="index.php?action=updateAvatar"
                                method="POST"
                                enctype="multipart/form-data"
                                class="avatar-form">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="avatar-actions">
                                    <label for="avatar-input" class="profile-edit-photo">modifier</label>
                                    <button type="submit" class="profile-edit-photo">enregistrer</button>
                                </div>
                                <input
                                type="file"
                                id="avatar-input"
                                name="avatar"
                                accept="image/jpeg,image/png,image/webp"
                                required>    
                            </form>
                </div>
                <hr class="profile-separator">
                <div class="profile-identity">
                    <h2><?= htmlspecialchars($user->getPseudo()) ?></h2>
                    <p class="profile-membership">
                        Membre depuis <?= htmlspecialchars($user->getMembershipDuration()) ?>
                    </p>
                    <div class="profile-book-count">
                        <span class="profile-book-label">BIBLIOTHÈQUE</span>
                        <p class="profile-book-total">
                            <img src="assets/images/profile_bookcount.svg" alt="" aria-hidden="true">
                            <span><?= count($books)?> livres</span>
                        </p>
                        <a href="index.php?action=addBook" class="add-book-link">ajouter un livre</a>
                    </div>
                </div>
            </div>

            <div class="profile-card profile-information">
                <h2>Vos informations personnelles</h2>
                <form id="profile-form" action="index.php?action=updateProfile" method="POST" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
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
                        <input type="hidden" name="password-confirmation" id="password-confirmation">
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
                    <script src="assets/js/profile.js" defer></script>
                </form>
                <dialog id="password-dialog">
                    <h3>Confirmer le mot de passe</h3>
                    <p>Veuillez saisir à nouveau votre nouveau mot de passe.</p>
                    <input
                        type="password"
                        id="password-dialog-input"
                        placeholder="Confirmer le mot de passe"
                        autocomplete="new-password"
                    >
                    <p id="password-dialog-error" hidden>
                        Les mots de passe ne correspondent pas.
                    </p>
                    <button type="button" id="password-dialog-cancel">Annuler</button>
                    <button type="button" id="password-dialog-confirm">Confirmer</button>
                </dialog>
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
                                    <img class="library-book-cover" src="<?= htmlspecialchars($book->getImagePath(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="Couverture du livre" width="70">
                                </td>
                                <td><?= htmlspecialchars($book->getTitle()) ?></td>
                                <td><?= htmlspecialchars($book->getAuthor()) ?></td>
                                <td><?= htmlspecialchars( mb_strimwidth($book->getDescription(), 0, 85, '…', 'UTF-8'), ENT_QUOTES,'UTF-8') ?></td>
                                <td>
                                    <?php if ($book->getStatus() === 'disponible'): ?>
                                        <img src="assets/images/book_status_available.svg" alt="Disponible">
                                    <?php else: ?>
                                        <img src="assets/images/book_status_unavailable.svg" alt="Indisponible">
                                    <?php endif; ?>
                                </td>
                                <td class="library-actions">
                                    <a href="index.php?action=editBook&id=<?=  $book->getId() ?>" class="library-edit">Éditer</a>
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
<script src="assets/js/avatar-preview.js" defer></script>
<?php require __DIR__ . '/partials/footer.php'; ?>