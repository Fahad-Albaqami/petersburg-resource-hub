<?php

declare(strict_types=1);

namespace Tests;

/** Each test repeats something that was possible in the 2022 version. */
final class OldSecurityHolesTest extends SiteTestCase
{
    public function testAnonymousVisitorCannotDeleteResourceOrMessage(): void
    {
        $id = $this->addResource();
        $this->app()->messages->add(['first_name' => 'A', 'last_name' => 'B', 'phone' => '', 'email' => 'a@example.org', 'body' => 'Hi']);

        self::assertRedirect('/login', $this->post("/admin/resources/$id/delete"));
        self::assertRedirect('/login', $this->post('/admin/messages/1/delete'));
        self::assertSame(1, $this->countRows('resources'));
        self::assertSame(1, $this->countRows('messages'));
    }

    /** @dataProvider adminPages */
    public function testEveryAdminPageIsClosedToVisitorsAndMembers(string $method, string $path): void
    {
        $send = fn () => $method === 'GET' ? $this->get($path) : $this->post($path, ['admin' => '1']);

        $response = $send();
        self::assertRedirect('/login', $response);
        self::assertSame('', $response->body);

        $this->signInAs(admin: false);
        self::assertSame(403, $send()->status);
    }

    /** @return list<array{string, string}> */
    public static function adminPages(): array
    {
        return [
            ['GET', '/admin'], ['GET', '/admin/resources'], ['GET', '/admin/resources/new'],
            ['GET', '/admin/resources/1'], ['GET', '/admin/users'],
            ['POST', '/admin/resources'], ['POST', '/admin/resources/from-website'], ['POST', '/admin/resources/1'], ['POST', '/admin/resources/1/delete'],
            ['POST', '/admin/messages/1/delete'], ['POST', '/admin/users/1/role'],
        ];
    }

    public function testSqlTypedIntoFormsIsStoredAsPlainText(): void
    {
        $attack = "x', '1'); DROP TABLE users; --";
        $this->post('/contact', ['first_name' => $attack, 'last_name' => 'B', 'email' => 'a@example.org', 'body' => $attack]);
        self::assertSame($attack, $this->app()->messages->all()[0]['body']);

        $this->post('/register', ['first_name' => $attack, 'last_name' => 'B', 'email' => 'b@example.org', 'password' => 'long-enough-password', 'password_again' => 'long-enough-password']);
        $user = $this->app()->users->findByEmail('b@example.org');
        self::assertSame($attack, $user['first_name']);
        self::assertSame(0, (int) $user['is_admin']);
    }

    public function testSqlInSearchAndAddressDoesNothing(): void
    {
        $this->addResource();
        self::assertStringNotContainsString('Food pantry', $this->get('/resources', ['q' => "' OR 1=1 -- "])->body);

        $this->signInAs(admin: true);
        self::assertSame(404, $this->get('/admin/resources/1 OR 1=1')->status);
        self::assertSame(404, $this->post('/admin/resources/0 OR 1=1/delete')->status);
        self::assertSame(1, $this->countRows('resources'));
    }

    public function testScriptsInMessagesAndListingsAreShownAsText(): void
    {
        $script = '<script>alert(1)</script>';
        $this->addResource(['title' => $script, 'description' => $script]);
        $this->app()->messages->add(['first_name' => $script, 'last_name' => 'B', 'phone' => '', 'email' => 'a@example.org', 'body' => $script]);
        $this->signInAs(admin: true);

        foreach (['/', '/resources', '/admin', '/admin/resources', '/admin/resources/1'] as $page) {
            $body = $this->get($page)->body;
            self::assertStringContainsString('&lt;script&gt;alert(1)', $body, $page);
            self::assertStringNotContainsString($script, $body, $page);
        }
    }

    public function testPasswordsAreStoredWithBcryptNotMd5(): void
    {
        $this->signInAs(admin: false);
        $hash = $this->pdo->query('SELECT password_hash FROM users')->fetchColumn();
        self::assertSame('bcrypt', password_get_info($hash)['algoName']);
    }

    public function testFormWithoutItsSecurityTokenIsRefused(): void
    {
        $id = $this->addResource();
        $this->signInAs(admin: true);

        foreach (['', 'wrong', ['array']] as $token) {
            self::assertSame(403, $this->post("/admin/resources/$id/delete", ['csrf' => $token])->status);
        }
        self::assertSame(1, $this->countRows('resources'));
    }

    public function testVisitorCannotMakeThemselvesAdminWhenRegistering(): void
    {
        $this->post('/register', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.org', 'password' => 'long-enough-password', 'password_again' => 'long-enough-password', 'is_admin' => '1']);
        self::assertSame(0, (int) $this->app()->users->findByEmail('a@example.org')['is_admin']);
    }
}
