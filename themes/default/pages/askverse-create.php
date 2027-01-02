<?php
declare(strict_types=1);

$csrfToken = (string) ($csrfToken ?? '');
$error = (string) ($error ?? '');
$oldTitle = (string) ($oldTitle ?? '');
$oldContent = (string) ($oldContent ?? '');
$oldTags = (string) ($oldTags ?? '');
$oldCode = (string) ($oldCode ?? '');
$oldCodeLanguage = (string) ($oldCodeLanguage ?? 'text');
$hasCode = trim($oldCode) !== '';
$codeLanguages = [
    'text' => $t('askverse.create.plain_text'),
    'php' => 'PHP',
    'javascript' => 'JavaScript',
    'html' => 'HTML',
    'css' => 'CSS',
    'sql' => 'SQL',
    'bash' => 'Bash',
    'python' => 'Python',
    'c' => 'C',
    'cpp' => 'C++',
    'java' => 'Java',
    'json' => 'JSON',
];

if ($hasCode && $oldCodeLanguage !== '') {
    $codeLanguages[$oldCodeLanguage] ??= $oldCodeLanguage;
}

$isEditing = !empty($editingQuestion);
$formAction = $isEditing
    ? '/askverse/' . rawurlencode((string) $editingQuestion['uuid'])
    : '/askverse';

$escape = static fn (string $value): string =>
    htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<div class="container">
    <section class="askverse-page">

        <header class="askverse-header">
            <div class="askverse-header-content">
                <h1>
                    <?= $escape(
                        $isEditing
                            ? $t('askverse.create.edit_title')
                            : $t('askverse.create.title')
                    ) ?>
                </h1>

                <p>
                    <?= $escape(
                        $isEditing
                            ? $t('askverse.create.edit_description')
                            : $t('askverse.create.description')
                    ) ?>
                </p>
            </div>
        </header>

        <div class="askverse-form-container">

            <?php if ($error !== ''): ?>
                <div class="askverse-form-error" role="alert">
                    <?= $escape($error) ?>
                </div>
            <?php endif; ?>

            <form
                class="askverse-create-form"
                action="<?= $escape($formAction) ?>"
                method="post"
                enctype="multipart/form-data"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape($csrfToken) ?>"
                >

                <div class="askverse-form-group">
                    <label for="askverse-title">
                        <?= $escape($t('askverse.create.question_title')) ?>
                    </label>

                    <input
                        type="text"
                        id="askverse-title"
                        name="title"
                        maxlength="255"
                        required
                        value="<?= $escape($oldTitle) ?>"
                        placeholder="<?= $escape($t('askverse.create.title_placeholder')) ?>"
                    >

                    <small>
                        <?= $escape($t('askverse.create.title_help')) ?>
                    </small>
                </div>

                <div class="askverse-form-group">
                    <label for="askverse-content">
                        <?= $escape($t('askverse.create.content_label')) ?>
                    </label>

                    <textarea
                        id="askverse-content"
                        name="content"
                        rows="10"
                        required
                        placeholder="<?= $escape($t('askverse.create.content_placeholder')) ?>"
                    ><?= $escape($oldContent) ?></textarea>

                    <small>
                        <?= $escape($t('askverse.create.content_help')) ?>
                    </small>
                </div>

                <div class="askverse-code-section">

                    <button
                        type="button"
                        class="askverse-code-toggle"
                        aria-expanded="<?= $hasCode ? 'true' : 'false' ?>"
                        aria-controls="askverse-code-composer"
                        onclick="
                            const composer = document.getElementById('askverse-code-composer');
                            composer.hidden = !composer.hidden;
                            this.setAttribute('aria-expanded', String(!composer.hidden));
                        "
                    >
                        <i class="fa-solid fa-code" aria-hidden="true"></i>
                        <?= $escape($t('ping.composer.code')) ?>
                    </button>

                    <div
                        id="askverse-code-composer"
                        class="askverse-code-composer"
                        <?= $hasCode ? '' : 'hidden' ?>
                    >
                        <div class="askverse-form-group">
                            <label for="askverse-code-language">
                                <?= $escape($t('ping.composer.code_language')) ?>
                            </label>

                            <select
                                id="askverse-code-language"
                                name="code_language"
                            >
                                <?php foreach ($codeLanguages as $languageId => $languageLabel): ?>
                                    <option
                                        value="<?= $escape((string) $languageId) ?>"
                                        <?= (string) $languageId === $oldCodeLanguage ? 'selected' : '' ?>
                                    ><?= $escape($languageLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="askverse-form-group">
                            <textarea
                                id="askverse-code"
                                name="code"
                                aria-label="<?= $escape($t('ping.composer.code')) ?>"
                                aria-describedby="askverse-code-counter"
                                rows="10"
                                maxlength="10000"
                                spellcheck="false"
                                placeholder="<?= $escape($t('ping.composer.code_placeholder')) ?>"
                            ><?= $escape($oldCode) ?></textarea>

                            <small id="askverse-code-counter"></small>
                        </div>
                    </div>

                </div>

                <div class="askverse-form-group">
                    <label for="askverse-tags">
                        <?= $escape($t('askverse.create.tags_label')) ?>
                    </label>

                    <input
                        type="text"
                        id="askverse-tags"
                        name="tags"
                        value="<?= $escape($oldTags) ?>"
                        placeholder="<?= $escape($t('askverse.create.tags_placeholder')) ?>"
                    >

                    <small>
                        <?= $escape($t('askverse.create.tags_help')) ?>
                    </small>
                </div>

                <?php if (!$isEditing): ?>
                    <div class="askverse-form-group">
                        <label for="askverse-attachments">
                            <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                            <?= $escape($t('askverse.attachments.label')) ?>
                        </label>

                        <input
                            type="file"
                            id="askverse-attachments"
                            name="attachments[]"
                            accept="image/jpeg,image/png,image/webp,image/gif,image/avif"
                            multiple
                        >

                        <small>
                            <?= $escape($t('askverse.attachments.help')) ?>
                        </small>
                    </div>
                <?php endif; ?>

                <div class="askverse-form-actions">
                    <a href="/askverse" class="askverse-cancel">
                        <?= $escape($t('askverse.create.cancel')) ?>
                    </a>

                    <button type="submit" class="askverse-submit">
                        <?= $escape(
                            $isEditing
                                ? $t('askverse.create.edit_submit')
                                : $t('askverse.create.submit')
                        ) ?>
                    </button>
                </div>

            </form>

        </div>

    </section>
</div>

<script>
    (() => {
        const code = document.getElementById('askverse-code');
        const counter = document.getElementById('askverse-code-counter');
        const updateCounter = () => {
            counter.textContent = `${code.value.length} / ${code.maxLength}`;
        };

        code.addEventListener('input', updateCounter);
        window.addEventListener('pageshow', updateCounter);
        updateCounter();
    })();
</script>
