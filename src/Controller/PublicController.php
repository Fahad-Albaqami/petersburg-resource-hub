<?php

declare(strict_types=1);

namespace App\Controller;

use App\App;
use App\Data\Category;
use App\Http\Request;
use App\Http\Response;
use App\Service\Validator;

final class PublicController
{
    public function __construct(private readonly App $app)
    {
    }

    public function home(Request $request): Response
    {
        return $this->app->page('home', 'Find help in Petersburg, Virginia', [
            'resources' => $this->app->resources->search(),
        ]);
    }

    public function resources(Request $request): Response
    {
        $category = Category::tryFrom($request->queryText('category'));
        $words = $request->queryText('q');

        return $this->app->page('resources', $category?->label() ?? 'All resources', [
            'category' => $category,
            'words' => $words,
            'resources' => $this->app->resources->search($category, $words),
        ]);
    }

    public function about(Request $request): Response
    {
        return $this->app->page('about', 'About');
    }

    public function contactForm(Request $request): Response
    {
        return $this->app->page('contact', 'Contact us', ['values' => [], 'errors' => []]);
    }

    public function sendMessage(Request $request): Response
    {
        $check = (new Validator($request->form))
            ->text('first_name', 'your first name', 100)
            ->text('last_name', 'your last name', 100)
            ->email('email')
            ->phone('phone')
            ->text('body', 'your message', 5000);

        $key = "contact|$request->ip";
        if ($check->passes() && $this->app->limiter->tooMany($key, 5, 3600)) {
            $check->fail('form', 'You have sent several messages already. Try again in an hour.');
        }
        if (!$check->passes()) {
            return $this->app->page('contact', 'Contact us', ['values' => $check->values, 'errors' => $check->errors], 422);
        }

        $this->app->limiter->record($key);
        $this->app->messages->add($check->values);
        $this->app->session->flash('Message sent. Thank you for getting in touch.');

        return Response::redirect('/contact');
    }
}
