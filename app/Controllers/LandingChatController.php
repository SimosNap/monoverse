<?php
declare(strict_types=1);

namespace Monoverse\Controllers;

use Monoverse\Core\Response;
use Monoverse\Core\Session;
use Monoverse\Core\View;
use Monoverse\Services\NotificationService;
use Monoverse\Services\SimosNapService;
use Monoverse\Core\Blocks\BlockManager;
use Monoverse\Services\SettingsService;

class LandingChatController extends BaseController
{
    public function __construct(
        View $view,
        Response $response,
        Session $session,
        NotificationService $notifications,
        private SimosNapService $simosnap,
        private BlockManager $blockManager,
        SettingsService $settings
    ) {
        parent::__construct(
            $view,
            $response,
            $session,
            $notifications,
            $settings
        );
    }

    private function entryData(): array
    {
        $settings = $this->settings->all();
        $user = $this->session->get('auth.user');
        $profile = $this->view->getShared('currentProfile');
        $channel = (string) ($settings['chat_default_channel'] ?? '#chat');
        $info = $this->simosnap->getChannel($channel);

        return [
            'user' => is_array($user) ? $user : [],
            'profile' => is_array($profile) ? $profile : [],
            'defaultChannel' => $channel,
            'chatTitle' => (string) ($settings['chat_title'] ?? $channel . ' - Chat'),
            'chatTheme' => (string) ($settings['chat_theme'] ?? 'Osprey'),
            'channelFilter' => (string) ($settings['chat_channel_filter'] ?? 'all'),
            'stateKey' => (string) ($settings['chat_state_key'] ?? ''),
            'kiwiUrl' => 'https://kiwiirc.simosnap.com/login.php',
            'channelInfo' => $info,
            'registeredOnly' => str_contains((string) ($info['modes'] ?? ''), 'R'),
        ];
    }

    public function entry(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $html = $this->view->component('chat-entry', $this->entryData());

        $this->response
            ->status(200)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->send($html);
    }

    public function index(): void
    {
        $entry = $this->entryData();
        $channelFeatures = $this->simosnap->getChannelFeatures($entry['channelInfo']);

        $blocksBeforeEntry = $this->blockManager->renderArea(
            'landing-chat',
            'before-entry'
        );

        $blocksEntryLeftBefore = $this->blockManager->renderArea(
            'landing-chat',
            'entry-left-before'
        );

        $blocksEntryLeftAfter = $this->blockManager->renderArea(
            'landing-chat',
            'entry-left-after'
        );

        $blocksEntryRightBefore = $this->blockManager->renderArea(
            'landing-chat',
            'entry-right-before'
        );

        $blocksEntryRightAfter = $this->blockManager->renderArea(
            'landing-chat',
            'entry-right-after'
        );

        $blocksAfterEntry = $this->blockManager->renderArea(
            'landing-chat',
            'after-entry'
        );

        $blocksBeforeFooter = $this->blockManager->renderArea(
            'landing-chat',
            'before-footer'
        );

        $this->render('landing-chat', $entry + [
            'title' => $entry['chatTitle'],
            'chatEntry' => $entry,
            'channelFeatures' => $channelFeatures,
            'blocksBeforeEntry' => $blocksBeforeEntry,
            'blocksEntryLeftBefore' => $blocksEntryLeftBefore,
            'blocksEntryLeftAfter' => $blocksEntryLeftAfter,
            'blocksEntryRightBefore' => $blocksEntryRightBefore,
            'blocksEntryRightAfter' => $blocksEntryRightAfter,
            'blocksAfterEntry' => $blocksAfterEntry,
            'blocksBeforeFooter' => $blocksBeforeFooter,
            'blockCssFiles' => $this->blockManager->stylesheets(),
            'blockJsFiles' => $this->blockManager->scripts(),
        ]);
    }
}
