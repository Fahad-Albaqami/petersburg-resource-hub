<?php

declare(strict_types=1);

namespace App;

use App\Controller\AccountController;
use App\Controller\AdminController;
use App\Controller\PublicController;
use App\Crawler\PageFetcher;
use App\Crawler\SafeFetcher;
use App\Crawler\WebsiteReader;
use App\Data\Messages;
use App\Data\Resources;
use App\Data\Users;
use App\Http\HttpError;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Service\ImageStore;
use App\Service\RateLimiter;
use PDO;

/** Takes one request and returns one response. */
final class App
{
    public readonly Users $users;
    public readonly Resources $resources;
    public readonly Messages $messages;
    public readonly RateLimiter $limiter;
    public readonly ImageStore $images;
    public readonly WebsiteReader $websites;
    private readonly View $view;

    /** @var array<string, mixed>|null */
    private ?array $user = null;

    public function __construct(PDO $pdo, public readonly Session $session, string $uploadDir, ?PageFetcher $fetcher = null)
    {
        $this->users = new Users($pdo);
        $this->resources = new Resources($pdo);
        $this->messages = new Messages($pdo);
        $this->limiter = new RateLimiter($pdo);
        $this->images = new ImageStore($uploadDir);
        $this->websites = new WebsiteReader($fetcher ?? new SafeFetcher());
        $this->view = new View(dirname(__DIR__) . '/templates');
    }

    public function handle(Request $request): Response
    {
        try {
            $this->loadUser();

            return $this->dispatch($request);
        } catch (HttpError $error) {
            return $error->response;
        }
    }

    private function dispatch(Request $request): Response
    {
        // Two rules are checked here for every page, so a new page cannot forget them.
        if (preg_match('#^/admin(/|$)#', $request->path) === 1) {
            $this->requireAdmin();
        }
        // PHP drops the whole form when an upload is over the server's size limit.
        if ($request->method === 'POST' && $request->form === []) {
            throw $this->error(413, 'Nothing was received', 'If you added a picture, choose one smaller than 4 MB and try again.');
        }
        if ($request->method === 'POST' && !$this->session->csrfMatches($request->form['csrf'] ?? null)) {
            throw $this->error(403, 'This form expired', 'Go back, reload the page and send the form again.');
        }

        $public = new PublicController($this);
        $account = new AccountController($this);
        $admin = new AdminController($this);

        $routes = [
            ['GET', '/', $public->home(...)],
            ['GET', '/resources', $public->resources(...)],
            ['GET', '/about', $public->about(...)],
            ['GET', '/contact', $public->contactForm(...)],
            ['POST', '/contact', $public->sendMessage(...)],

            ['GET', '/register', $account->registerForm(...)],
            ['POST', '/register', $account->register(...)],
            ['GET', '/login', $account->loginForm(...)],
            ['POST', '/login', $account->login(...)],
            ['POST', '/logout', $account->logout(...)],
            ['GET', '/profile', $account->profile(...)],

            ['GET', '/admin', $admin->messages(...)],
            ['POST', '/admin/messages/{id}/delete', $admin->deleteMessage(...)],
            ['GET', '/admin/resources', $admin->resources(...)],
            ['POST', '/admin/resources', $admin->addResource(...)],
            ['GET', '/admin/resources/new', $admin->newResource(...)],
            ['POST', '/admin/resources/from-website', $admin->readWebsite(...)],
            ['GET', '/admin/resources/{id}', $admin->editResource(...)],
            ['POST', '/admin/resources/{id}', $admin->updateResource(...)],
            ['POST', '/admin/resources/{id}/delete', $admin->deleteResource(...)],
            ['GET', '/admin/users', $admin->users(...)],
            ['POST', '/admin/users/{id}/role', $admin->changeRole(...)],
        ];

        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $pathExists = false;
        foreach ($routes as [$routeMethod, $pattern, $action]) {
            $regex = '#^' . str_replace('{id}', '([1-9][0-9]{0,8})', $pattern) . '$#D';
            if (preg_match($regex, $request->path, $match) !== 1) {
                continue;
            }
            $pathExists = true;
            if ($routeMethod === $method) {
                return isset($match[1]) ? $action($request, (int) $match[1]) : $action($request);
            }
        }

        throw $pathExists
            ? $this->error(405, 'That did not work', 'This address does not accept that kind of request.')
            : $this->error(404, 'Page not found', 'The address may be wrong, or the page may have moved.');
    }

    /** @param array<string, mixed> $data */
    public function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        return new Response($this->view->render($template, $data + [
            'title' => $title,
            'user' => $this->user,
            'csrf' => $this->session->csrfToken(),
            'flash' => $this->session->takeFlash(),
            'isAdminArea' => str_starts_with($template, 'admin/'),
            'current' => $template,
        ]), $status);
    }

    public function error(int $status, string $heading, string $advice): HttpError
    {
        return new HttpError($this->page('error', $heading, compact('heading', 'advice'), $status));
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        return $this->user;
    }

    /** @return array<string, mixed> */
    public function requireUser(): array
    {
        return $this->user ?? throw new HttpError(Response::redirect('/login'));
    }

    private function requireAdmin(): void
    {
        if ((int) $this->requireUser()['is_admin'] !== 1) {
            throw $this->error(403, 'Admins only', 'Your account does not have access to this page.');
        }
    }

    /** Reads the account fresh each time, so removing someone's admin access works immediately. */
    private function loadUser(): void
    {
        $id = $this->session->userId();
        $this->user = $id === null ? null : $this->users->find($id);
    }
}
