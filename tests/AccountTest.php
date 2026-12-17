<?php

declare(strict_types=1);

namespace Tests;

final class AccountTest extends SiteTestCase
{
    private const FORM = [
        'first_name' => 'Ana', 'last_name' => 'Diaz', 'email' => 'Ana@Example.org',
        'password' => 'long-enough-password', 'password_again' => 'long-enough-password',
    ];

    public function testRegisterSignOutAndSignInAgain(): void
    {
        self::assertRedirect('/profile', $this->post('/register', self::FORM));
        self::assertStringContainsString('Ana Diaz', $this->get('/profile')->body);

        self::assertRedirect('/', $this->post('/logout'));
        self::assertRedirect('/login', $this->get('/profile'));

        self::assertRedirect('/profile', $this->post('/login', ['email' => 'ana@example.org', 'password' => 'long-enough-password']));
        self::assertSame(200, $this->get('/profile')->status);
    }

    /**
     * @dataProvider badRegistrations
     * @param array<string, mixed> $change
     */
    public function testBadRegistrationIsExplained(array $change, string $message): void
    {
        $response = $this->post('/register', $change + self::FORM);
        self::assertSame(422, $response->status);
        self::assertStringContainsString($message, $response->body);
        self::assertStringNotContainsString('long-enough-password', $response->body);
        self::assertSame(0, $this->countRows('users'));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function badRegistrations(): array
    {
        return [
            'blank name' => [['first_name' => '   '], 'Enter your first name.'],
            'name is a list' => [['first_name' => ['x']], 'Enter your first name.'],
            'bad email' => [['email' => 'ana@'], 'Enter a full email address'],
            '9 characters' => [['password' => '123456789', 'password_again' => '123456789'], 'Use at least 10 characters.'],
            'mismatch' => [['password_again' => 'something-else'], 'The two passwords do not match.'],
        ];
    }

    public function testTenCharacterPasswordIsAccepted(): void
    {
        self::assertRedirect('/profile', $this->post('/register', ['password' => '1234567890', 'password_again' => '1234567890'] + self::FORM));
    }

    public function testEmailCanOnlyBeUsedOnceWhateverItsCapitals(): void
    {
        $this->post('/register', self::FORM);
        $this->post('/logout');
        $response = $this->post('/register', ['email' => 'ANA@EXAMPLE.ORG'] + self::FORM);
        self::assertSame(422, $response->status);
        self::assertSame(1, $this->countRows('users'));
    }

    public function testWrongEmailAndWrongPasswordGiveTheSameMessage(): void
    {
        $this->app()->users->add('Ana', 'Diaz', 'ana@example.org', 'long-enough-password');
        foreach (['ana@example.org', 'nobody@example.org'] as $email) {
            $response = $this->post('/login', ['email' => $email, 'password' => 'wrong']);
            self::assertSame(422, $response->status);
            self::assertStringContainsString('The email or password is wrong.', $response->body);
        }
    }

    public function testSixthWrongTryIsBlockedEvenWithTheRightPassword(): void
    {
        $this->app()->users->add('Ana', 'Diaz', 'ana@example.org', 'long-enough-password');
        for ($i = 1; $i <= 5; $i++) {
            self::assertSame(422, $this->post('/login', ['email' => 'ana@example.org', 'password' => 'wrong'])->status);
        }
        self::assertSame(429, $this->post('/login', ['email' => 'ana@example.org', 'password' => 'long-enough-password'])->status);

        $this->pdo->exec('UPDATE attempts SET attempted_at = attempted_at - 901');
        self::assertRedirect('/profile', $this->post('/login', ['email' => 'ana@example.org', 'password' => 'long-enough-password']));
    }

    public function testSignOutNeedsAFormNotALink(): void
    {
        $this->signInAs(admin: false);
        self::assertSame(405, $this->get('/logout')->status);
        self::assertSame(200, $this->get('/profile')->status);
    }
}
