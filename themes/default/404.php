<?php
declare(strict_types=1);

$heading = $t('common.not_found.title');
$title = '404 – ' . $heading;
$escape = static fn (string $text): string =>
    htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

$links = [];
if (($settings['navigation_show_members'] ?? '1') === '1') {
    $links[] = ['/members', 'fa-users', $t('navigation.members')];
}
if (($settings['navigation_show_ping'] ?? '1') === '1') {
    $links[] = ['/ping', 'fa-comments', 'Ping'];
}
if (($settings['navigation_show_chanzine'] ?? '1') === '1') {
    $links[] = ['/chanzine', 'fa-newspaper', 'Chanzine'];
}
?>

<section class="empty-state">
    <div class="empty-state-icon">
        <i class="fa-solid fa-compass" aria-hidden="true"></i>
    </div>

    <h1>404</h1>
    <h2><?= $escape($heading) ?></h2>
    <p><?= $escape($t('common.not_found.description')) ?></p>

    <div class="empty-state-actions">
        <a href="/" class="btn btn-primary">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <?= $escape($t('common.not_found.home')) ?>
        </a>

        <button type="button" class="btn btn-secondary" onclick="history.back()">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <?= $escape($t('common.not_found.back')) ?>
        </button>
    </div>

    <?php if ($links !== []): ?>
        <div class="empty-state-links">
            <span id="not-found-links"><?= $escape($t('common.not_found.links')) ?></span>
            <nav aria-labelledby="not-found-links">
                <?php foreach ($links as [$href, $icon, $label]): ?>
                    <a href="<?= $escape($href) ?>">
                        <i class="fa-solid <?= $escape($icon) ?>" aria-hidden="true"></i>
                        <?= $escape($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    <?php endif; ?>
</section>
