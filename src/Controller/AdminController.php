<?php

declare(strict_types=1);

namespace App\Controller;

use App\App;
use App\Data\Category;
use App\Http\Request;
use App\Http\Response;
use App\Service\Validator;

/** App::dispatch() has already checked that the visitor is an admin. */
final class AdminController
{
    public function __construct(private readonly App $app)
    {
    }

    public function messages(Request $request): Response
    {
        return $this->app->page('admin/messages', 'Messages', [
            'messages' => $this->app->messages->all(),
            'counts' => $this->counts(),
        ]);
    }

    public function deleteMessage(Request $request, int $id): Response
    {
        $this->app->messages->delete($id);

        return $this->done('Message deleted.', '/admin');
    }

    public function resources(Request $request): Response
    {
        return $this->app->page('admin/resources', 'Resources', [
            'resources' => $this->app->resources->search(),
            'counts' => $this->counts(),
        ]);
    }

    public function newResource(Request $request): Response
    {
        return $this->form(null, [], []);
    }

    /** Fills in the form from a website. Nothing is saved until the admin checks it and presses "Add resource". */
    public function readWebsite(Request $request): Response
    {
        $check = (new Validator(['url' => $request->form['website'] ?? '']))->url('url');
        $website = $check->values['url'];
        $found = $check->passes() ? $this->app->websites->read($website) : null;
        if ($found === null) {
            $error = $check->errors['url']
                ?? 'This website could not be read. It may be offline, not public, or not allow crawlers. You can fill in the form yourself.';

            return $this->app->page('admin/resource-form', 'Add a resource', [
                'existing' => null,
                'values' => ['url' => $check->passes() ? $website : ''],
                'errors' => [],
                'website' => $website,
                'websiteError' => $error,
            ], 422);
        }

        return $this->app->page('admin/resource-form', 'Add a resource', [
            'existing' => null,
            'values' => $found['values'],
            'errors' => [],
            'website' => $website,
            'pagesRead' => $found['pages'],
        ]);
    }

    public function addResource(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function editResource(Request $request, int $id): Response
    {
        $resource = $this->findOrFail($id);

        return $this->form($resource, $resource, []);
    }

    public function updateResource(Request $request, int $id): Response
    {
        return $this->save($request, $this->findOrFail($id));
    }

    public function deleteResource(Request $request, int $id): Response
    {
        $resource = $this->findOrFail($id);
        $this->app->resources->delete($id);
        $this->app->images->delete($resource['image']);

        return $this->done("“{$resource['title']}” deleted.", '/admin/resources');
    }

    public function users(Request $request): Response
    {
        return $this->app->page('admin/users', 'Users', [
            'people' => $this->app->users->all(),
            'counts' => $this->counts(),
        ]);
    }

    public function changeRole(Request $request, int $id): Response
    {
        // Admins cannot change themselves, so the site always keeps at least one admin.
        if ($id === (int) $this->app->requireUser()['id']) {
            throw $this->app->error(422, 'You cannot change your own access', 'Ask another admin to do it.');
        }
        $person = $this->app->users->find($id)
            ?? throw $this->app->error(404, 'User not found', 'The account may have been removed.');
        $makeAdmin = ($request->form['admin'] ?? '') === '1';
        $this->app->users->setAdmin($id, $makeAdmin);

        return $this->done(
            $person['first_name'] . ($makeAdmin ? ' is now an admin.' : ' is no longer an admin.'),
            '/admin/users',
        );
    }

    /** @param array<string, mixed>|null $existing */
    private function save(Request $request, ?array $existing): Response
    {
        $check = (new Validator($request->form))
            ->text('title', 'a name', 150)
            ->text('description', 'a description', 1000)
            ->choice('category', array_column(Category::cases(), 'value'), 'Choose a category.')
            ->url('url')
            ->phone('phone')
            ->email('email', required: false)
            ->text('address', 'the address', 200, required: false);

        $newImage = null;
        if ($check->passes()) {
            [$newImage, $problem] = $this->app->images->save($request->file('image'));
            if ($problem !== null) {
                $check->fail('image', $problem);
            }
        }
        if (!$check->passes()) {
            return $this->form($existing, $check->values, $check->errors);
        }

        if ($existing === null) {
            $this->app->resources->add($check->values, $newImage);

            return $this->done("“{$check->values['title']}” added.", '/admin/resources');
        }

        $this->app->resources->update((int) $existing['id'], $check->values, $newImage ?? $existing['image']);
        if ($newImage !== null) {
            $this->app->images->delete($existing['image']);
        }

        return $this->done("“{$check->values['title']}” saved.", '/admin/resources');
    }

    /**
     * @param array<string, mixed>|null $existing
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function form(?array $existing, array $values, array $errors): Response
    {
        return $this->app->page(
            'admin/resource-form',
            $existing === null ? 'Add a resource' : 'Edit resource',
            compact('existing', 'values', 'errors'),
            $errors === [] ? 200 : 422,
        );
    }

    /** @return array<string, mixed> */
    private function findOrFail(int $id): array
    {
        return $this->app->resources->find($id)
            ?? throw $this->app->error(404, 'Resource not found', 'It may have been deleted.');
    }

    private function done(string $message, string $next): Response
    {
        $this->app->session->flash($message);

        return Response::redirect($next);
    }

    /** @return array{messages: int, resources: int, users: int} */
    private function counts(): array
    {
        return [
            'messages' => $this->app->messages->count(),
            'resources' => $this->app->resources->count(),
            'users' => $this->app->users->count(),
        ];
    }
}
