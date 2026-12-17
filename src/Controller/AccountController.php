<?php

declare(strict_types=1);

namespace App\Controller;

use App\App;
use App\Http\Request;
use App\Http\Response;
use App\Service\Validator;
use PDOException;

final class AccountController
{
    private const LOGIN_LIMIT = 5;
    private const LOGIN_WINDOW = 900;

    public function __construct(private readonly App $app)
    {
    }

    public function registerForm(Request $request): Response
    {
        return $this->app->user() !== null
            ? Response::redirect('/profile')
            : $this->app->page('register', 'Create an account', ['values' => [], 'errors' => []]);
    }

    public function register(Request $request): Response
    {
        $check = (new Validator($request->form))
            ->text('first_name', 'your first name', 100)
            ->text('last_name', 'your last name', 100)
            ->email('email')
            ->newPassword('password', 'password_again');
        $taken = 'An account with this email already exists. Sign in instead.';

        if ($check->passes() && $this->app->users->findByEmail($check->values['email']) !== null) {
            $check->fail('email', $taken);
        }
        if ($check->passes()) {
            try {
                $id = $this->app->users->add(
                    $check->values['first_name'],
                    $check->values['last_name'],
                    $check->values['email'],
                    $request->form['password'],
                );
                $this->app->session->signIn($id);
                $this->app->session->flash('Account created. You are signed in.');

                return Response::redirect('/profile');
            } catch (PDOException $error) {
                // Two sign-ups with one email at the same moment: the database refuses the second.
                if (!str_starts_with((string) $error->getCode(), '23')) {
                    throw $error;
                }
                $check->fail('email', $taken);
            }
        }

        return $this->app->page('register', 'Create an account', ['values' => $check->values, 'errors' => $check->errors], 422);
    }

    public function loginForm(Request $request): Response
    {
        return $this->app->user() !== null
            ? Response::redirect('/profile')
            : $this->app->page('login', 'Sign in', ['email' => '', 'error' => null]);
    }

    public function login(Request $request): Response
    {
        $email = is_string($request->form['email'] ?? null) ? trim($request->form['email']) : '';
        $password = is_string($request->form['password'] ?? null) ? $request->form['password'] : '';
        $key = 'login|' . strtolower($email) . "|$request->ip";

        if ($this->app->limiter->tooMany($key, self::LOGIN_LIMIT, self::LOGIN_WINDOW)) {
            return $this->loginFailed($email, 'Too many tries. Wait 15 minutes, then try again.', 429);
        }

        $user = mb_check_encoding($email, 'UTF-8') ? $this->app->users->findByEmail($email) : null;
        // Always check a hash, so the time taken does not reveal which emails have accounts.
        $hash = $user['password_hash'] ?? '$2y$12$' . str_repeat('.', 53);
        if (!password_verify($password, $hash) || $user === null) {
            $this->app->limiter->record($key);

            return $this->loginFailed($email, 'The email or password is wrong.', 422);
        }

        $this->app->limiter->clear($key);
        $this->app->session->signIn((int) $user['id']);

        return Response::redirect((int) $user['is_admin'] === 1 ? '/admin' : '/profile');
    }

    public function logout(Request $request): Response
    {
        $this->app->session->signOut();
        $this->app->session->flash('You are signed out.');

        return Response::redirect('/');
    }

    public function profile(Request $request): Response
    {
        $this->app->requireUser();

        return $this->app->page('profile', 'Your account');
    }

    private function loginFailed(string $email, string $error, int $status): Response
    {
        return $this->app->page('login', 'Sign in', compact('email', 'error'), $status);
    }
}
