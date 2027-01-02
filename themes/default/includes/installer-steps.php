<?php

$steps = [
    'requirements',
    'edition',
    'database',
    'oauth',
    'admin',
    'summary',
    'install',
];

$currentReached = true;

?>

<nav class="installer-steps">

    <ol>

        <?php foreach ($steps as $key): ?>

            <?php

            if ($key === $installerStep) {
                $state = 'current';
                $currentReached = false;
            } elseif ($currentReached) {
                $state = 'done';
            } else {
                $state = 'pending';
            }

            ?>

            <li class="<?= $state ?>">

                <span class="step-circle"></span>

                <span class="step-label">
                    <?= htmlspecialchars($t('installer.steps.' . $key), ENT_QUOTES, 'UTF-8') ?>
                </span>

            </li>

        <?php endforeach; ?>

    </ol>

</nav>