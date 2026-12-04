<?php require __DIR__ . '/partials/header.php'; ?>

<div class="messaging-layout">
    <aside class="messaging-sidebar">
        <h1>Messagerie</h1>
        <?php foreach ($interlocuteurs as $conversationId => $data): ?>
            <?php $otherUser = $data['user'];
                $lastMessage = $data['lastMessage'];
                $avatar = $otherUser->getProfilePicture();
                $avatarPath = !empty($avatar)
                    ? 'uploads/avatars/' . $avatar
                    : 'assets/images/default_avatar.png';
                $isActive = $conversation !== null && $conversation->getId() === (int) $conversationId;
            ?>
            <a href="index.php?action=messagerie&userId=<?= (int) $otherUser->getId() ?>"
                class="messaging-conversation<?= $isActive ? ' active' : '' ?>">
                <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Avatar de <?= htmlspecialchars($otherUser->getPseudo(), ENT_QUOTES, 'UTF-8') ?>"
                    class="messaging-conversation-avatar">
                <span class="messaging-conversation-name">
                    <?= htmlspecialchars($otherUser->getPseudo(), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <?php if ($lastMessage !== null): ?>
                    <span class="messaging-conversation-date">
                        <?= $lastMessage->getDateCreated()->format('H:i') ?>
                    </span>
                    <p class="messaging-conversation-preview">
                        <?= htmlspecialchars($lastMessage->getContent(), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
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
            <div class="messaging-history">
                <?php foreach ($messages as $message): ?>
                    <?php
                        $isSent = $message->getSenderId() === $userId;
                        $date = $message->getDateCreated()->format('d.m H:i');
                    ?>
                    <div class="messaging-message <?= $isSent ? 'sent' : 'received' ?>">
                        <?php if (!$isSent): ?>
                            <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                                alt="Avatar de l'expéditeur"
                                class="messaging-message-avatar">
                        <?php endif; ?>
                        <div class="messaging-message-body">
                            <span class="messaging-message-date">
                                <?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p><?= nl2br(htmlspecialchars($message->getContent(), ENT_QUOTES, 'UTF-8')) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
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