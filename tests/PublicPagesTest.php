<?php

declare(strict_types=1);

namespace Tests;

use App\Data\Category;
use App\Data\Database;

final class PublicPagesTest extends SiteTestCase
{
    public function testSampleListingsLoadAndCoverEveryCategory(): void
    {
        Database::addSampleResources($this->pdo);
        foreach (Category::cases() as $category) {
            self::assertNotSame([], $this->app()->resources->search($category), $category->value);
        }
        self::assertStringContainsString('See all 10 resources', $this->get('/')->body);
    }

    public function testSearchAndCategoryWorkTogether(): void
    {
        $this->addResource(['title' => 'Pantry North']);
        $this->addResource(['title' => 'Pantry jobs', 'category' => 'work']);

        $body = $this->get('/resources', ['q' => 'pantry', 'category' => 'work'])->body;
        self::assertStringContainsString('Pantry jobs', $body);
        self::assertStringNotContainsString('Pantry North', $body);
        self::assertStringContainsString('1 result', $body);
    }

    public function testEveryCategoryHasItsPicture(): void
    {
        foreach (Category::cases() as $category) {
            $path = "/assets/img/scenes/$category->value.svg";
            self::assertFileExists(dirname(__DIR__) . "/public$path");
            self::assertStringContainsString($path, $this->get('/resources', ['category' => $category->value])->body);
        }
        self::assertStringNotContainsString('/scenes/', $this->get('/resources')->body);
    }

    public function testPercentSignIsSearchedLiterally(): void
    {
        $this->addResource(['title' => 'Plain']);
        $this->addResource(['title' => 'Save 50% today']);
        $body = $this->get('/resources', ['q' => '%'])->body;
        self::assertStringContainsString('Save 50% today', $body);
        self::assertStringNotContainsString('<h3>Plain</h3>', $body);
    }

    public function testNoResultsSuggestsWhatToDo(): void
    {
        $response = $this->get('/resources', ['q' => 'zzz']);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('Nothing matches', $response->body);
    }

    public function testOddSearchInputDoesNotBreakThePage(): void
    {
        self::assertSame(200, $this->get('/resources', ['q' => ['a'], 'category' => ['b']])->status);
        self::assertSame(200, $this->get('/resources', ['q' => "\xff", 'category' => 'nope'])->status);
    }

    public function testContactMessageReachesTheAdminPage(): void
    {
        $form = ['first_name' => 'Ana', 'last_name' => 'Diaz', 'email' => 'ana@example.org', 'phone' => '804-555-0100', 'body' => 'Please add the library.'];
        self::assertRedirect('/contact', $this->post('/contact', $form));
        self::assertStringContainsString('Message sent.', $this->get('/contact')->body);

        $this->signInAs(admin: true);
        $body = $this->get('/admin')->body;
        self::assertStringContainsString('Please add the library.', $body);
        self::assertStringContainsString('804-555-0100', $body);
    }

    public function testContactKeepsWhatWasTypedWhenSomethingIsWrong(): void
    {
        $response = $this->post('/contact', ['first_name' => 'Ana', 'email' => 'nope', 'body' => 'Keep me']);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('Keep me', $response->body);
        self::assertSame(0, $this->countRows('messages'));
    }

    public function testSixthMessageInAnHourIsRefused(): void
    {
        $form = ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.org', 'body' => 'Hi'];
        for ($i = 1; $i <= 5; $i++) {
            self::assertRedirect('/contact', $this->post('/contact', $form));
        }
        self::assertSame(422, $this->post('/contact', $form)->status);
        self::assertSame(5, $this->countRows('messages'));
    }

    public function testUnknownPageIsA404(): void
    {
        self::assertSame(404, $this->get('/nope')->status);
    }
}
