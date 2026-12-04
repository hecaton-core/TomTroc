<?php require __DIR__ . '/partials/header.php'; ?>

<div class="messaging-layout">
    <aside class="messaging-sidebar">
        <h1>Messagerie</h1>
        <!-- Liste des conversations à venir -->
    </aside>

    <section class="messaging-content">
        <?php if ($recipient !== null): ?>
            <div class="messaging-recipient">
                <?php $avatar = $recipient->getProfilePicture();
                    $avatarPath = !empty($avatar)
                    ? 'uploads/avatars/' . $avatar
                    : 'assets/images/default_avatar.png';?>
                <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Avatar de <?= htmlspecialchars($recipient->getPseudo(), ENT_QUOTES, 'UTF-8') ?>"
                    class="messaging-recipient-avatar">
                <h2><?= htmlspecialchars($recipient->getPseudo(), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <form
                class="messaging-form"
                action="index.php?action=sendMessage"
                method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input
                    type="hidden"
                    name="recipient_id"
                    value="<?= (int) $recipient->getId() ?>">
                <textarea
                    name="content"
                    placeholder="Tapez votre message ici"
                    required
                    maxlength="5000"></textarea>
                <button type="submit">Envoyer</button>
            </form>
        <?php else: ?>
            <p>Sélectionnez une conversation.</p>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>