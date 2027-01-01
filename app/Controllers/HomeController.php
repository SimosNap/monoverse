<?php
declare(strict_types=1);

namespace Monoverse\Controllers;

use Monoverse\Services\SettingsService;

final class HomeController
{
    public const SECTIONS = [
        'chat' => LandingChatController::class,
        'members' => MembersController::class,
        'ping' => PingController::class,
        'chanzine' => ChanzineController::class,
        'events' => EventsController::class,
        'faq' => FaqController::class,
        'askverse' => AskVerseController::class,
        'register' => RegisterController::class,
    ];

    public function __construct(
        private SettingsService $settings,
        private PageController $pages,
        private array $sections
    ) {
    }

    public static function pageId(string $value): ?int
    {
        if (!str_starts_with($value, 'page:')) {
            return null;
        }

        $id = (int) substr($value, 5);

        return $id > 0 && $value === 'page:' . $id ? $id : null;
    }

    public function index(): void
    {
        $settings = $this->settings->all();
        $home = (string) ($settings['site_homepage'] ?? 'chat');
        $pageId = self::pageId($home);

        if ($pageId !== null && $this->pages->showHome($pageId)) {
            return;
        }

        if ($home === 'askverse' && ($settings['askverse_enabled'] ?? '1') !== '1') {
            $home = 'chat';
        }

        $controller = $this->sections[$home] ?? $this->sections['chat'];
        $controller->index();
    }
}
