<?php
declare(strict_types=1);

$blockWidth = (int) ($block['width'] ?? 12);

if (!in_array($blockWidth, [3, 4, 6, 8, 9, 12], true)) {
    $blockWidth = 12;
}

if ($buttonLabel === '') {
    $buttonLabel = $t('navigation.join_chat');
}
?>
<div class="mv-chat-entry-widget mv-block-width-<?= $blockWidth ?>">
    <a
        class="mv-chat-entry-button"
        href="/chat#entra"
        data-chat-entry-open
        aria-haspopup="dialog"
        aria-controls="mv-chat-dialog"
    >
        <?php if ($showIcon): ?>
            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
        <?php endif; ?>
        <span><?= htmlspecialchars($buttonLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </a>
</div>
