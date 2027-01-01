<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$errors = is_array($errors ?? null) ? $errors : [];
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$text = static fn (string $key): string => $e($t('admin.settings.' . $key));
$checked = static fn (string $key, string $default = '1'): string =>
    ($settings[$key] ?? $default) === '1' ? 'checked' : '';

$groups = [
    'home' => 'house',
    'site' => 'globe',
    'appearance' => 'palette',
    'content' => 'newspaper',
    'services' => 'plug',
];

$home = (string) ($settings['site_homepage'] ?? 'chat');
$homeSections = $homeSections ?? ['chat'];
$askEnabled = ($settings['askverse_enabled'] ?? '1') === '1';
$pageLabels = [];
foreach (($homePages ?? []) as $item) {
    $pageLabels['page:' . $item['id']] = $item['title'] . ' (/' . $item['slug'] . ')';
}
$homeMissing = (!in_array($home, $homeSections, true) && !isset($pageLabels[$home]))
    || ($home === 'askverse' && !$askEnabled);
if ($homeMissing) {
    $home = 'chat';
}

$localeOptions = ['it', 'en'];
$siteLocales = explode(',', (string) ($settings['available_locales'] ?? 'it'));
$brandAssets = [
    'logo' => ['logo', '.png,.jpg,.jpeg,.webp,.svg'],
    'favicon' => ['favicon', '.ico,.png,.svg'],
    'apple_touch_icon' => ['apple-touch-icon', '.png'],
    'og_image' => ['opengraph', '.jpg,.jpeg,.png,.webp'],
];
?>
<section class="mv-admin-page mv-settings" id="settings-top">
    <header class="mv-admin-page-header">
        <p class="mv-admin-page-kicker"><?= $text('page.kicker') ?></p>
        <h1><?= $text('page.title') ?></h1>
        <p><?= $text('page.description') ?></p>
    </header>

    <?php if ($errors !== []): ?>
        <div class="mv-admin-alert mv-admin-alert-error" role="alert">
            <?php foreach ($errors as $field => $error): ?>
                <p><a href="#<?= $e($field) ?>"><?= $field === 'site_homepage'
                    ? $text('homepage.invalid') : $text('errors.' . $field) ?></a></p>
            <?php endforeach; ?>
        </div>
    <?php elseif (!empty($success)): ?>
        <div class="mv-alert mv-alert-success" role="status">
            <?php $removed = str_starts_with((string) $success, 'removed:site_') ? substr($success, strlen('removed:site_')) : ''; ?>
            <?php if (isset($brandAssets[$removed])): ?>
                <strong><?= $text('brand.' . $removed . '.label') ?></strong> · <?= $text('success.removed') ?>
            <?php else: ?>
                <?= $text('success.title') ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <nav class="mv-settings-index" aria-label="<?= $text('sections.label') ?>">
        <?php foreach ($groups as $group => $icon): ?>
            <a href="#settings-<?= $group ?>">
                <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
                <?= $text('sections.' . $group) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="mv-settings-tools">
        <div class="mv-settings-filter" hidden>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input id="settings-filter" type="search" autocomplete="off"
                aria-label="<?= $text('search.label') ?>" placeholder="<?= $text('search.label') ?>"
                aria-controls="site-settings">
            <button type="button" class="mv-admin-button" id="settings-reset" hidden>
                <?= $text('search.reset') ?>
            </button>
        </div>
        <button type="submit" class="mv-admin-button" form="site-settings">
            <i class="fa-solid fa-check" aria-hidden="true"></i><?= $text('save') ?>
        </button>
    </div>

    <p class="mv-settings-result" role="status" hidden
        data-count="<?= $text('search.count') ?>"
        data-empty="<?= $text('search.empty') ?>"></p>

    <form id="site-settings" method="post" action="/admin/settings"
        enctype="multipart/form-data" class="mv-admin-settings-form">

        <section class="mv-admin-card mv-settings-group" id="settings-home" tabindex="-1">
            <h2><?= $text('sections.home') ?></h2>
            <div class="mv-admin-settings-section">
                <div class="mv-admin-field">
                    <label for="site_homepage"><?= $text('homepage.title') ?></label>
                    <select id="site_homepage" name="site_homepage" aria-describedby="homepage-help">
                        <optgroup label="<?= $text('homepage.sections') ?>">
                            <?php foreach ($homeSections as $section): ?>
                                <option value="<?= $e($section) ?>" <?= $home === $section ? 'selected' : '' ?>
                                    <?= $section === 'askverse' && !$askEnabled ? 'disabled' : '' ?>>
                                    <?= $text('homepage.' . $section) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php if ($pageLabels !== []): ?>
                            <optgroup label="<?= $text('homepage.pages') ?>">
                                <?php foreach ($pageLabels as $key => $label): ?>
                                    <option value="<?= $e($key) ?>" <?= $home === $key ? 'selected' : '' ?>>
                                        <?= $e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                    <span id="homepage-help" class="mv-admin-field-help"><?= $text('homepage.help') ?></span>
                    <?php if ($homeMissing && empty($errors['site_homepage'])): ?>
                        <span class="mv-alert mv-alert-warning" role="alert"><?= $text('homepage.missing') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mv-admin-settings-section" id="settings-navigation">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('navigation.title') ?></h3>
                    <p><?= $text('navigation.help') ?></p>
                </div>
                <div class="mv-admin-field mv-settings-wide mv-settings-chat">
                    <input type="hidden" name="navigation_show_chat" value="0">
                    <label class="admin-checkbox">
                        <input type="checkbox" name="navigation_show_chat" value="1"
                            aria-describedby="menu-chat-help" <?= $checked('navigation_show_chat') ?>>
                        <span><?= $text('navigation.chat') ?></span>
                    </label>
                    <span class="mv-admin-field-help" id="menu-chat-help"><?= $text('navigation.chat_help') ?></span>
                </div>
                <div class="mv-settings-links mv-settings-wide">
                    <?php foreach (['members', 'ping', 'chanzine', 'events', 'faq', 'askverse'] as $link): ?>
                        <label class="admin-checkbox">
                            <input type="checkbox" name="navigation_show_<?= $link ?>" value="1"
                                <?= $checked('navigation_show_' . $link) ?>>
                            <span><?= $text('navigation.' . $link) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="mv-admin-field mv-settings-wide">
                    <label class="admin-checkbox">
                        <input type="checkbox" name="pages_navigation_main" value="1" <?= $checked('pages_navigation_main') ?>>
                        <span><?= $text('pages_navigation.enable') ?></span>
                    </label>
                    <span class="mv-admin-field-help"><?= $text('pages_navigation.summary') ?></span>
                </div>
            </div>
        </section>

        <section class="mv-admin-card mv-settings-group" id="settings-site" tabindex="-1">
            <h2><?= $text('sections.site') ?></h2>
            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('identity.title') ?></h3>
                </div>
                <div class="mv-admin-field">
                    <label for="site_name"><?= $text('identity.site_name.label') ?></label>
                    <input type="text" id="site_name" name="site_name" required
                        value="<?= $e($settings['site_name'] ?? 'Monoverse') ?>">
                </div>
                <div class="mv-admin-field">
                    <label for="site_tagline"><?= $text('identity.tagline.label') ?></label>
                    <input type="text" id="site_tagline" name="site_tagline"
                        value="<?= $e($settings['site_tagline'] ?? 'IRC community websites by SimosNap') ?>">
                </div>
            </div>

            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('language.title') ?></h3>
                </div>
                <div class="mv-admin-field">
                    <label for="default_locale"><?= $text('language.default_label') ?></label>
                    <select id="default_locale" name="default_locale">
                        <?php foreach ($localeOptions as $localeCode): ?>
                            <option value="<?= $localeCode ?>"
                                <?= ($settings['default_locale'] ?? 'it') === $localeCode ? 'selected' : '' ?>>
                                <?= $text('language.locales.' . $localeCode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mv-admin-field" role="group" id="available_locales" tabindex="-1"
                    aria-labelledby="locales-label">
                    <span class="mv-admin-field-label" id="locales-label"><?= $text('language.available_label') ?></span>
                    <?php foreach ($localeOptions as $localeCode): ?>
                        <label class="admin-checkbox">
                            <input type="checkbox" name="available_locales[]" value="<?= $localeCode ?>"
                                <?= in_array($localeCode, $siteLocales, true) ? 'checked' : '' ?>>
                            <span><?= $text('language.locales.' . $localeCode) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <span class="mv-admin-field-help"><?= $text('language.available_help') ?></span>
                </div>
            </div>

            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('seo.title') ?></h3>
                </div>
                <div class="mv-admin-field">
                    <label for="site_url"><?= $text('seo.site_url.label') ?></label>
                    <input type="url" id="site_url" name="site_url" placeholder="https://community.example.org"
                        value="<?= $e($settings['site_url'] ?? '') ?>">
                    <span class="mv-admin-field-help">
                        <?= $text('seo.site_url.help_before') ?> <strong>https://</strong>.
                        <?= $text('seo.site_url.help_after') ?>
                    </span>
                </div>
                <div class="mv-admin-field">
                    <label for="meta_description"><?= $text('seo.meta_description.label') ?></label>
                    <textarea id="meta_description" name="meta_description" rows="4" maxlength="320"
                        placeholder="<?= $text('seo.meta_description.placeholder') ?>"><?= $e($settings['meta_description'] ?? '') ?></textarea>
                    <span class="mv-admin-field-help"><?= $text('seo.meta_description.help') ?></span>
                </div>
            </div>
        </section>

        <section class="mv-admin-card mv-settings-group" id="settings-appearance" tabindex="-1">
            <h2><?= $text('sections.appearance') ?></h2>
            <div class="mv-admin-settings-section">
                <div class="mv-admin-field">
                    <label for="site_theme"><?= $text('brand.theme.label') ?></label>
                    <select id="site_theme" name="site_theme">
                        <?php foreach (($themes ?? []) as $themeOption): ?>
                            <option value="<?= $e($themeOption) ?>"
                                <?= ($settings['site_theme'] ?? 'default') === $themeOption ? 'selected' : '' ?>>
                                <?= $e(ucfirst($themeOption)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mv-admin-field">
                    <label class="admin-checkbox">
                        <input type="checkbox" name="header_show_brand_text" value="1" <?= $checked('header_show_brand_text') ?>>
                        <span><?= $text('brand.header_text.label') ?></span>
                    </label>
                    <span class="mv-admin-field-help"><?= $text('brand.header_text.help') ?></span>
                </div>
            </div>

            <div class="mv-admin-settings-section">
                <?php foreach ($brandAssets as $key => [$asset, $accept]): ?>
                    <?php $field = 'site_' . $key; ?>
                    <div class="mv-admin-field">
                        <label for="<?= $field ?>"><?= $text('brand.' . $key . '.label') ?></label>
                        <?php if (!empty($settings[$field])): ?>
                            <div class="mv-admin-brand-preview">
                                <img src="/storage/brand/<?= $e($settings[$field]) ?>"
                                    alt="<?= $text('brand.' . $key . '.alt') ?>">
                            </div>
                            <button type="submit" class="mv-admin-button is-danger" name="asset" value="<?= $asset ?>"
                                formaction="/admin/settings/brand/delete" formmethod="post" formnovalidate
                                onclick="return confirm(<?= $e(json_encode($t('admin.settings.brand.' . $key . '.delete_confirm'))) ?>)">
                                <?= $text('brand.' . $key . '.delete') ?>
                            </button>
                        <?php endif; ?>
                        <input type="file" id="<?= $field ?>" name="<?= $field ?>" accept="<?= $accept ?>">
                        <span class="mv-admin-field-help"><?= $text('brand.' . $key . '.help') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mv-admin-card mv-settings-group" id="settings-content" tabindex="-1">
            <h2><?= $text('sections.content') ?></h2>
            <?php foreach (['chanzine', 'events'] as $channel): ?>
                <div class="mv-admin-settings-section">
                    <div class="mv-admin-settings-section-heading">
                        <h3><?= $text($channel . '.title') ?></h3>
                    </div>
                    <div class="mv-admin-field">
                        <label class="admin-checkbox">
                            <input type="checkbox" name="<?= $channel ?>_user_submissions_enabled" value="1"
                                <?= $checked($channel . '_user_submissions_enabled', '0') ?>>
                            <span><?= $text($channel . '.user_submissions') ?></span>
                        </label>
                        <span class="mv-admin-field-help"><?= $text($channel . '.user_submissions_help') ?></span>
                    </div>
                    <?php if ($channel === 'chanzine'): ?>
                        <div class="mv-admin-field">
                            <label for="chanzine_ping_author_name"><?= $text('chanzine.ping_author_name') ?></label>
                            <input type="text" id="chanzine_ping_author_name" name="chanzine_ping_author_name"
                                value="<?= $e($settings['chanzine_ping_author_name'] ?? 'Chanzine') ?>" maxlength="100">
                            <span class="mv-admin-field-help"><?= $text('chanzine.ping_author_name_help') ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('media.title') ?></h3>
                </div>
                <?php foreach (['audio', 'video'] as $kind): ?>
                    <?php $limit = 'media_' . $kind . '_max_mb'; ?>
                    <div class="mv-admin-field">
                        <label class="admin-checkbox">
                            <input type="checkbox" name="media_<?= $kind ?>_upload_enabled" value="1"
                                <?= $checked('media_' . $kind . '_upload_enabled') ?>>
                            <span><?= $text('media.' . $kind . '.enable') ?></span>
                        </label>
                        <span class="mv-admin-field-help"><?= $text('media.' . $kind . '.enable_help') ?></span>
                    </div>
                    <div class="mv-admin-field">
                        <label for="<?= $limit ?>"><?= $text('media.' . $kind . '.limit_label') ?></label>
                        <input type="number" id="<?= $limit ?>" name="<?= $limit ?>" min="1" step="1" required
                            value="<?= $e($settings[$limit] ?? '50') ?>">
                    </div>
                <?php endforeach; ?>
                <div class="mv-admin-field mv-settings-wide">
                    <label class="admin-checkbox">
                        <input type="checkbox" name="media_require_text_with_audio_video" value="1"
                            <?= $checked('media_require_text_with_audio_video') ?>>
                        <span><?= $text('media.require_text.label') ?></span>
                    </label>
                    <span class="mv-admin-field-help"><?= $text('media.require_text.help') ?></span>
                </div>
            </div>
        </section>

        <section class="mv-admin-card mv-settings-group" id="settings-services" tabindex="-1">
            <h2><?= $text('sections.services') ?></h2>
            <div class="mv-admin-settings-section">
                <div class="mv-admin-field">
                    <label class="admin-checkbox">
                        <input type="checkbox" id="askverse_enabled" name="askverse_enabled" value="1" <?= $checked('askverse_enabled') ?>>
                        <span><?= $text('modules.askverse.label') ?></span>
                    </label>
                    <span class="mv-admin-field-help"><?= $text('modules.askverse.help') ?></span>
                </div>
            </div>

            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('crypto.title') ?></h3>
                </div>
                <?php foreach (['enable' => 'enabled', 'profiles' => 'profiles_enabled', 'pings' => 'pings_enabled'] as $key => $suffix): ?>
                    <div class="mv-admin-field<?= $key === 'enable' ? ' mv-settings-wide' : '' ?>">
                        <label class="admin-checkbox">
                            <input type="checkbox" name="crypto_tips_<?= $suffix ?>" value="1"
                                <?= $checked('crypto_tips_' . $suffix, $key === 'enable' ? '0' : '1') ?>>
                            <span><?= $text('crypto.' . $key . '.label') ?></span>
                        </label>
                        <span class="mv-admin-field-help"><?= $text('crypto.' . $key . '.help') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mv-admin-settings-section">
                <div class="mv-admin-settings-section-heading">
                    <h3><?= $text('github.title') ?></h3>
                    <p><?= $text('github.description') ?></p>
                </div>
                <div class="mv-admin-field">
                    <label for="github_api_token"><?= $text('github.token_label') ?></label>
                    <input type="password" id="github_api_token" name="github_api_token" value=""
                        autocomplete="new-password" placeholder="<?= $text(!empty($settings['github_api_token'])
                            ? 'github.token_configured' : 'github.token_placeholder') ?>">
                    <span class="mv-admin-field-help"><?= $text('github.token_help') ?></span>
                </div>
            </div>
        </section>
        <div class="mv-settings-end">
            <a href="#settings-top"><?= $text('sections.top') ?></a>
            <button type="submit" class="mv-admin-button"><?= $text('save') ?></button>
        </div>
    </form>
</section>

<script>
(() => {
    const form = document.getElementById('site-settings');
    const home = document.getElementById('site_homepage');
    const enabled = document.getElementById('askverse_enabled');
    const ask = home.querySelector('option[value="askverse"]');
    if (ask && enabled) {
        const sync = () => {
            if (!enabled.checked && home.value === 'askverse') home.value = 'chat';
            ask.disabled = !enabled.checked;
        };
        enabled.addEventListener('change', sync);
        sync();
    }

    const filter = document.getElementById('settings-filter');
    const reset = document.getElementById('settings-reset');
    const result = document.querySelector('.mv-settings-result');
    const clean = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    // Search labels and hints only. Never index typed values or the titles of published pages.
    const groups = Array.from(form.querySelectorAll('.mv-settings-group'), group => {
        const heading = group.querySelector('h2').textContent;
        const sections = Array.from(group.querySelectorAll('.mv-admin-settings-section'), section => {
            const labels = section.querySelectorAll('h3, label, .mv-admin-field-label, .mv-admin-field-help, p');
            const fields = Array.from(labels, label => label.textContent);
            return { section, text: clean([heading, ...fields].join(' ')) };
        });
        return { group, sections };
    });

    function applyFilter() {
        const query = clean(filter.value);
        const words = query.split(/\s+/);
        let count = 0;
        for (const { group, sections } of groups) {
            let matches = 0;
            for (const { section, text } of sections) {
                section.hidden = !words.every(word => text.includes(word));
                if (!section.hidden) matches++;
            }
            group.hidden = matches === 0;
            count += matches;
        }
        reset.hidden = !query;
        result.hidden = !query;
        result.textContent = !query ? '' : count
            ? result.dataset.count.replace('{count}', String(count))
            : result.dataset.empty;
    }

    function clearFilter() {
        if (filter.value !== '') {
            filter.value = '';
            applyFilter();
        }
    }

    const tools = document.querySelector('.mv-settings-tools');
    filter.addEventListener('input', () => {
        applyFilter();
        if (tools.getBoundingClientRect().top <= 1) {
            document.querySelector('.mv-settings-index').scrollIntoView({ block: 'start' });
        }
    });
    reset.addEventListener('click', () => {
        clearFilter();
        filter.focus();
    });
    document.querySelector('.mv-settings-index').addEventListener('click', clearFilter);
    document.querySelector('.mv-settings').addEventListener('click', event => {
        if (event.target.closest('.mv-admin-alert a')) clearFilter();
    });
    // Restore every required field before the browser tries to focus a validation error.
    form.addEventListener('invalid', clearFilter, true);
    window.addEventListener('pageshow', applyFilter);
    filter.parentElement.hidden = false;
    applyFilter();
})();
</script>
