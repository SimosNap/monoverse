<?php
$dashboardSections = [
    'chanzine' => ['fa-newspaper', '/admin/articles', ['published_articles', 'submitted_articles', 'drafts']],
    'ping' => ['fa-comments', '/ping', ['public_pings', 'recent_pings', 'public_pongs']],
    'members' => ['fa-users', '/admin/members', ['registered_members', 'recent_members', 'public_profiles']],
];
$dashboardLabel = static fn(string $key): string =>
    htmlspecialchars($t('admin.dashboard.' . $key), ENT_QUOTES, 'UTF-8');
$separator = ($currentLocale ?? 'it') === 'en' ? ',' : '.';
?>
<section class="mv-dashboard">
    <header class="mv-admin-page-header">
        <h1><?= htmlspecialchars($t('admin.navigation.dashboard'), ENT_QUOTES, 'UTF-8') ?></h1>
    </header>

    <div class="mv-dashboard-grid">
        <?php foreach (($dashboardStats ?? []) as $group => $counts): ?>
            <?php [$icon, $url, $metrics] = $dashboardSections[$group]; ?>
            <section class="mv-admin-card mv-dashboard-panel">
                <h2>
                    <a href="<?= $url ?>">
                        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                        <?= $dashboardLabel($group) ?>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </h2>
                <?php if ($counts === null): ?>
                    <p><?= $dashboardLabel('unavailable') ?></p>
                <?php else: ?>
                    <dl>
                        <?php foreach ($metrics as $key): ?>
                            <div>
                                <dt><?= $dashboardLabel($key) ?></dt>
                                <dd><?= number_format($counts[$key], 0, '.', $separator) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
