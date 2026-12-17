<?php

declare(strict_types=1);

namespace Tests;

use App\App;
use App\Config;
use App\Crawler\PageFetcher;
use App\Data\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Sends requests through the whole app with a fresh database for each test.
 * Uses SQLite in memory, or the database in TEST_DB_DSN when that is set.
 */
abstract class SiteTestCase extends TestCase
{
    protected PDO $pdo;
    protected string $uploads;
    protected ?PageFetcher $fetcher = null;

    /** @var array<string, mixed> */
    protected array $session = [];

    protected function setUp(): void
    {
        $this->uploads = sys_get_temp_dir() . '/hub-' . bin2hex(random_bytes(6));
        mkdir($this->uploads);
        $this->session = [];
        $this->pdo = Database::connect(new Config(
            getenv('TEST_DB_DSN') ?: 'sqlite::memory:',
            getenv('TEST_DB_USER') ?: null,
            getenv('TEST_DB_PASSWORD') ?: null,
            $this->uploads,
        ));
        foreach (['users', 'resources', 'messages', 'attempts'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS $table");
        }
        Database::createTables($this->pdo);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->uploads/*") ?: []);
        rmdir($this->uploads);
    }

    protected function app(): App
    {
        return new App($this->pdo, new Session($this->session), $this->uploads, $this->fetcher);
    }

    /** @param array<string, mixed> $query */
    protected function get(string $path, array $query = []): Response
    {
        return $this->app()->handle(new Request('GET', $path, $query));
    }

    /**
     * Sends a form the way a browser would, including the security token.
     *
     * @param array<string, mixed> $form
     * @param array<string, mixed> $files
     */
    protected function post(string $path, array $form = [], array $files = []): Response
    {
        $form += ['csrf' => (new Session($this->session))->csrfToken()];

        return $this->app()->handle(new Request('POST', $path, [], $form, $files));
    }

    protected function signInAs(bool $admin): int
    {
        $id = $this->app()->users->add('Test', $admin ? 'Admin' : 'Member', uniqid() . '@example.org', 'long-enough-password', $admin);
        (new Session($this->session))->signIn($id);

        return $id;
    }

    /** @param array<string, ?string> $changes */
    protected function addResource(array $changes = [], ?string $image = null): int
    {
        return $this->app()->resources->add($changes + [
            'title' => 'Food pantry', 'description' => 'Free groceries', 'category' => 'food',
            'url' => 'https://example.org', 'phone' => null,
        ], $image);
    }

    protected function countRows(string $table): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    protected static function assertRedirect(string $to, Response $response): void
    {
        self::assertSame(303, $response->status, strip_tags($response->body));
        self::assertSame($to, $response->headers['Location']);
    }
}
