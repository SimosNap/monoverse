<?php
declare(strict_types=1);

namespace Monoverse\Core\Blocks\Community;

use Monoverse\Core\Blocks\BlockInterface;
use Monoverse\Core\View;

final class ChatEntryBlock implements BlockInterface
{
    public function __construct(private View $view)
    {
    }

    public function type(): string
    {
        return 'chat-entry';
    }

    public function label(): string
    {
        return 'Entra in chat';
    }

    public function category(): string
    {
        return 'community';
    }

    public function icon(): string
    {
        return 'fa-right-to-bracket';
    }

    public function description(): string
    {
        return 'Aggiunge un pulsante che apre il modulo di accesso alla chat nella pagina corrente.';
    }

    public function configurable(): bool
    {
        return true;
    }

    public function template(): string
    {
        return 'community/chat-entry';
    }

    public function stylesheets(): array
    {
        return [];
    }

    public function defaultSettings(): array
    {
        return ['show_icon' => true];
    }

    public function settingsForm(array $settings = []): array
    {
        return [
            [
                'type' => 'checkbox',
                'name' => 'show_icon',
                'label' => 'Mostra l’icona sul pulsante',
                'help' => 'Il titolo pubblico personalizza il testo del pulsante. Se lo lasci vuoto, il testo segue la lingua del sito.',
                'checked' => $this->showIcon($settings),
            ],
        ];
    }

    public function data(array $settings = [], array $context = []): array
    {
        $this->view->share('chatEntryWidget', true);

        return [
            'buttonLabel' => trim((string) ($context['block']['title'] ?? '')),
            'showIcon' => $this->showIcon($settings),
        ];
    }

    private function showIcon(array $settings): bool
    {
        return filter_var($settings['show_icon'] ?? true, FILTER_VALIDATE_BOOL);
    }
}
