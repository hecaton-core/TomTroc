<?php require __DIR__ . '/partials/header.php'; ?>

<main class="profile-page">
    <div class="public-profile-container">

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
                    </div>
                    <a href="index.php?action=messagerie&userId=<?= (int) $user->getId() ?>" class="public-profile-message">
                        Écrire un message
                    </a>
                </div>
            </div>
        </section>

        <section class="public-profile-library">
            <?php if (empty($books)): ?>
                <p>Cet utilisateur n'a pas encore ajouté de livres.</p>
            <?php else: ?>
                <table class="library-table">
                    <thead>
                        <tr>
                            <th>PHOTO</th>
                            <th>TITRE</th>
                            <th>AUTEUR</th>
                            <th>DESCRIPTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td>
                                    <img class="library-book-cover" src="uploads/books/<?= htmlspecialchars($book->getImage()) ?>" alt="Couverture du livre" width="70">
                                </td>
                                <td><?= htmlspecialchars($book->getTitle()) ?></td>
                                <td><?= htmlspecialchars($book->getAuthor()) ?></td>
                                <td><?= htmlspecialchars( mb_strimwidth($book->getDescription(), 0, 85, '…', 'UTF-8'), ENT_QUOTES,'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>