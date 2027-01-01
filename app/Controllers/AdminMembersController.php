<?php
declare(strict_types=1);

namespace Monoverse\Controllers;

use Monoverse\Core\Request;
use Monoverse\Core\Response;
use Monoverse\Core\View;
use Monoverse\Services\AdminAuthService;
use Monoverse\Services\AdminMemberService;
use Monoverse\Services\NavigationService;
use Monoverse\Services\Translator;

final class AdminMembersController
{
    public function __construct(
        private View $view,
        private Response $response,
        private Request $request,
        private AdminAuthService $auth,
        private NavigationService $navigation,
        private AdminMemberService $members,
        private Translator $translator
    ) {
    }

    public function index(): void
    {
        if (!$this->auth->check()) {
            $this->response->redirect('/admin/login');
            return;
        }
        if (!$this->auth->can('site')) {
            $this->response->redirect('/admin');
            return;
        }

        $query = $this->request->query('q', '');
        $query = is_string($query) ? trim($query) : '';
        $visibility = $this->request->query('visibility', '');
        if (!in_array($visibility, ['public', 'private'], true)) {
            $visibility = '';
        }
        $recent = $this->request->query('recent') === '1';
        $page = filter_var($this->request->query('page', '1'), FILTER_VALIDATE_INT);
        $result = $this->members->page($query, $visibility, max(1, (int) $page), $recent);

        $html = $this->view->render('admin-members', [
            'title' => $this->translator->translate('admin.navigation.members'),
            'admin' => $this->auth->user(),
            'navigation' => $this->navigation->items(),
            'query' => $query,
            'visibility' => $visibility,
            'recent' => $recent,
            'directory' => $result,
        ], 'admin-layout');

        $this->response
            ->status(200)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->send($html);
    }
}
