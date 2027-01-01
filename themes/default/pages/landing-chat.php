<?php
declare(strict_types=1);

$user = is_array($user ?? null) ? $user : [];
$settings = is_array($settings ?? null) ? $settings : [];

$isLogged = !empty($user['sub']);
?>

	<section class="mv-town">
		<?php if (!empty($settings['landing_show_hero'])): ?>

			<?php
			$channelName = (string) (
				$channelInfo['name']
					?? $defaultChannel
					?? '#community'
			);

			if (
				$channelName !== ''
				&& $channelName[0] !== '#'
			) {
				$channelName = '#' . $channelName;
			}
			?>

			<header class="mv-town-hero">

				<div class="mv-town-hero-identity">

					<span class="mv-town-hero-label">
						<?= htmlspecialchars(
							$t('landing_chat.hero.community'),
							ENT_QUOTES,
							'UTF-8'
						) ?>
					</span>

					<h1>
						<?= htmlspecialchars(
							$channelName,
							ENT_QUOTES,
							'UTF-8'
						) ?>
					</h1>

					<p>
						<?= htmlspecialchars(
							$t('landing_chat.hero.identity'),
							ENT_QUOTES,
							'UTF-8'
						) ?>
					</p>

				</div>

			</header>

		<?php endif; ?>

	<main class="mv-town-main">

	<?php if (!empty($blocksBeforeEntry)): ?>

		<section class="mv-block-area mv-block-area-before-entry">
			<?= $blocksBeforeEntry ?>
		</section>

	<?php endif; ?>

		<section class="mv-town-entry" id="entra">

			<div class="mv-town-entry-copy">

				<?php if (!empty($blocksEntryLeftBefore)): ?>

					<section class="mv-block-area mv-block-area-entry-left-before">
						<?= $blocksEntryLeftBefore ?>
					</section>

				<?php endif; ?>

				<?php if (!empty($settings['landing_show_channel_card'])): ?>

					<?= $component('landing-channel-card', [
						'channelInfo' => $channelInfo ?? [],
						'channelFeatures' => $channelFeatures ?? [],
						'isLogged' => $isLogged,
					]) ?>

				<?php endif; ?>

				<?php if (!empty($blocksEntryLeftAfter)): ?>

					<section class="mv-block-area mv-block-area-entry-left-after">
						<?= $blocksEntryLeftAfter ?>
					</section>

				<?php endif; ?>
			</div>

			<div class="mv-town-entry-form">

				<?php if (!empty($blocksEntryRightBefore)): ?>

					<section class="mv-block-area mv-block-area-entry-right-before">
						<?= $blocksEntryRightBefore ?>
					</section>

				<?php endif; ?>

				<?= $component('chat-entry', $chatEntry) ?>

				<?php if (!empty($blocksEntryRightAfter)): ?>

					<section class="mv-block-area mv-block-area-entry-right-after">
						<?= $blocksEntryRightAfter ?>
					</section>

				<?php endif; ?>

			</div>

		</section>
	<?php if (!empty($blocksAfterEntry)): ?>

		<section class="mv-block-area mv-block-area-after-entry">
			<?= $blocksAfterEntry ?>
		</section>

	<?php endif; ?>
	</main>
	<?php if (!empty($blocksBeforeFooter)): ?>

		<section class="mv-block-area mv-block-area-before-footer">
			<?= $blocksBeforeFooter ?>
		</section>

	<?php endif; ?>
	<footer class="mv-town-footer">

		<span>
			<?= htmlspecialchars(
				$t('landing_chat.footer.powered_by'),
				ENT_QUOTES,
				'UTF-8'
			) ?>
		</span>

		<?php if ($isLogged): ?>

			<a href="/account">
				<?= htmlspecialchars(
					$t('landing_chat.footer.account'),
					ENT_QUOTES,
					'UTF-8'
				) ?>
			</a>

		<?php else: ?>

			<a href="/oauth/login">
				<?= htmlspecialchars(
					$t('landing_chat.footer.login'),
					ENT_QUOTES,
					'UTF-8'
				) ?>
			</a>

		<?php endif; ?>

	</footer>

</section>
