<?php
declare(strict_types=1);

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$label = static fn (string $name, array $params = []): string =>
    $escape($t('admin.member_list.' . $name, $params));

$pageUrl = static function (int $number) use ($query, $visibility, $recent): string {
    $filters = ['page' => $number];
    if ($query !== '') {
        $filters['q'] = $query;
    }
    if ($visibility !== '') {
        $filters['visibility'] = $visibility;
    }
    if ($recent) {
        $filters['recent'] = '1';
    }
    return '/admin/members?' . http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
};
$dateFormat = ($currentLocale ?? 'it') === 'en' ? 'Y-m-d' : 'd/m/Y';
?>
<section class="mv-admin-page mv-admin-members">
    <header class="mv-admin-page-header">
        <h1><?= $escape($t('admin.navigation.members')) ?></h1>
        <p><?= $label('description') ?></p>
    </header>

    <form class="mv-admin-card mv-member-filters" action="/admin/members" method="get" role="search">
        <label>
            <span><?= $label('username') ?></span>
            <input type="search" name="q" value="<?= $escape($query) ?>" maxlength="100"
                autocomplete="off" placeholder="<?= $label('search_hint') ?>">
        </label>
        <label>
            <span><?= $label('visibility') ?></span>
            <select name="visibility">
                <option value=""><?= $label('all') ?></option>
                <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>><?= $label('public_only') ?></option>
                <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>><?= $label('private_only') ?></option>
            </select>
        </label>
        <label class="admin-checkbox">
            <input type="checkbox" name="recent" value="1" <?= $recent ? 'checked' : '' ?>>
            <span><?= $label('recent') ?></span>
        </label>
        <div class="mv-member-actions">
            <button type="submit" class="mv-admin-button"><?= $label('apply') ?></button>
            <?php if ($query !== '' || $visibility !== '' || $recent): ?>
                <a href="/admin/members"><?= $label('reset') ?></a>
            <?php endif; ?>
        </div>
    </form>

    <div class="mv-member-summary">
        <h2 id="members-results"><?= $label('results', ['total' => $directory['total']]) ?></h2>
        <a href="/members"><?= $label('directory') ?></a>
    </div>

    <?php if ($directory['members'] === []): ?>
        <p class="mv-empty-state"><?= $label('empty') ?></p>
    <?php else: ?>
        <div class="mv-admin-table-wrap">
            <table class="mv-admin-table" aria-labelledby="members-results">
                <thead>
                    <tr>
                        <th scope="col"><?= $label('username') ?></th>
                        <th scope="col"><?= $label('profile') ?></th>
                        <th scope="col" aria-sort="descending"><?= $label('registered') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($directory['members'] as $member): ?>
                        <?php
                        $username = (string) ($member['username'] ?? '');
                        $isPublic = (int) $member['is_public'] === 1 && $username !== '';
                        $created = (int) ($member['created_at'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <?php if ($isPublic): ?>
                                    <a href="/profile/<?= rawurlencode($username) ?>"><?= $escape($username) ?></a>
                                <?php else: ?>
                                    <?= $username !== '' ? $escape($username) : $label('unnamed') ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="<?= $isPublic ? 'is-public' : 'is-private' ?>">
                                    <?= $label($isPublic ? 'public' : 'private') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($created > 0): ?>
                                    <time datetime="<?= date('c', $created) ?>"><?= date($dateFormat, $created) ?></time>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($directory['pages'] > 1): ?>
        <nav class="mv-member-pagination" aria-label="<?= $label('pagination') ?>">
            <?php if ($directory['page'] > 1): ?>
                <a rel="prev" href="<?= $escape($pageUrl($directory['page'] - 1)) ?>"><?= $label('previous') ?></a>
            <?php endif; ?>
            <span><?= $label('page', ['page' => $directory['page'], 'last' => $directory['pages']]) ?></span>
            <?php if ($directory['page'] < $directory['pages']): ?>
                <a rel="next" href="<?= $escape($pageUrl($directory['page'] + 1)) ?>"><?= $label('next') ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
