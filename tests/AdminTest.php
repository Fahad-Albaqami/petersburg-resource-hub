<?php

declare(strict_types=1);

namespace Tests;

final class AdminTest extends SiteTestCase
{
    private const FORM = ['title' => 'Clinic', 'description' => 'Free checkups', 'category' => 'health', 'url' => 'https://example.org/clinic', 'phone' => '804-555-0100', 'email' => 'clinic@example.org', 'address' => '1 Main Street, Petersburg, VA 23803'];

    /** In the 2022 version, the "Add" form showed but never saved. */
    public function testAddedResourceAppearsOnTheSite(): void
    {
        $this->signInAs(admin: true);
        self::assertRedirect('/admin/resources', $this->post('/admin/resources', self::FORM));
        self::assertStringContainsString('Clinic', $this->get('/resources', ['category' => 'health'])->body);
    }

    /** In the 2022 version, every edit erased one of the fields. */
    public function testEditChangesOnlyWhatWasEdited(): void
    {
        $image = str_repeat('a', 32) . '.jpg';
        $id = $this->addResource(self::FORM, $image);
        $this->signInAs(admin: true);
        $this->post("/admin/resources/$id", ['title' => 'New name'] + self::FORM);

        $saved = $this->app()->resources->find($id);
        self::assertSame('New name', $saved['title']);
        self::assertSame($image, $saved['image']);
        foreach (['description', 'category', 'url', 'phone', 'email', 'address'] as $field) {
            self::assertSame(self::FORM[$field], $saved[$field]);
        }
    }

    /** @dataProvider badAddresses */
    public function testUnsafeWebAddressIsRefused(string $url): void
    {
        $this->signInAs(admin: true);
        self::assertSame(422, $this->post('/admin/resources', ['url' => $url] + self::FORM)->status);
        self::assertSame(0, $this->countRows('resources'));
    }

    /** @return list<array{string}> */
    public static function badAddresses(): array
    {
        return [['javascript:alert(1)'], ['javascript://example.org/%0aalert(1)'], ['example.org'], ['ftp://example.org'], ['https://'], ['']];
    }

    public function testUploadedPictureIsRedrawnAndOldOneRemoved(): void
    {
        $this->signInAs(admin: true);
        $this->post('/admin/resources', self::FORM, ['image' => $this->picture('<?php echo "hidden code";')]);
        $first = $this->app()->resources->find(1)['image'];
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.jpg$/', $first);
        self::assertStringNotContainsString('hidden code', (string) file_get_contents("$this->uploads/$first"));
        self::assertSame(640, getimagesize("$this->uploads/$first")[0]);

        $this->post('/admin/resources/1', self::FORM, ['image' => $this->picture()]);
        self::assertFileDoesNotExist("$this->uploads/$first");
        self::assertCount(1, glob("$this->uploads/*.jpg"));

        $this->post('/admin/resources/1/delete');
        self::assertCount(0, glob("$this->uploads/*.jpg"));
    }

    public function testCodeRenamedAsAPictureIsRefused(): void
    {
        $this->signInAs(admin: true);
        $path = "$this->uploads/upload.tmp";
        file_put_contents($path, '<?php echo 1;');
        $response = $this->post('/admin/resources', self::FORM, ['image' => ['name' => 'a.jpg', 'type' => 'image/jpeg', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK]]);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('Choose a JPG, PNG or WebP picture.', $response->body);
        self::assertSame(0, $this->countRows('resources'));
    }

    public function testOversizedUploadIsExplained(): void
    {
        $this->signInAs(admin: true);
        $response = $this->app()->handle(new \App\Http\Request('POST', '/admin/resources'));
        self::assertSame(413, $response->status);
        self::assertStringContainsString('smaller than 4 MB', $response->body);
    }

    public function testWebsiteDetailsFillTheFormButNothingIsSaved(): void
    {
        $this->fetcher = new FakeWebsite(['https://hope.example' => '<title>Hope &lt;b&gt;Pantry</title><a href="tel:8045550142">Call</a>']);
        $this->signInAs(admin: true);
        $response = $this->post('/admin/resources/from-website', ['website' => 'https://hope.example']);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('value="Hope &lt;b&gt;Pantry"', $response->body);
        self::assertStringContainsString('value="804-555-0142"', $response->body);
        self::assertSame(0, $this->countRows('resources'));
    }

    public function testWebsiteThatCannotBeReadIsExplained(): void
    {
        $this->signInAs(admin: true);
        foreach (['http://127.0.0.1/' => 'could not be read', 'nonsense' => 'Enter a full web address'] as $website => $message) {
            $response = $this->post('/admin/resources/from-website', compact('website'));
            self::assertSame(422, $response->status);
            self::assertStringContainsString($message, $response->body);
        }
    }

    public function testDeleteMessage(): void
    {
        $this->signInAs(admin: true);
        $this->app()->messages->add(['first_name' => 'A', 'last_name' => 'B', 'phone' => '', 'email' => 'a@example.org', 'body' => 'Hi']);
        self::assertRedirect('/admin', $this->post('/admin/messages/1/delete'));
        self::assertSame(0, $this->countRows('messages'));
    }

    public function testRemovingAdminAccessWorksImmediately(): void
    {
        $other = $this->signInAs(admin: true);
        $otherSession = $this->session;
        $this->session = [];
        $this->signInAs(admin: true);
        self::assertRedirect('/admin/users', $this->post("/admin/users/$other/role", ['admin' => '0']));

        $this->session = $otherSession;
        self::assertSame(403, $this->get('/admin')->status);
    }

    public function testAdminCannotRemoveTheirOwnAccess(): void
    {
        $me = $this->signInAs(admin: true);
        self::assertSame(422, $this->post("/admin/users/$me/role", ['admin' => '0'])->status);
        self::assertSame(200, $this->get('/admin')->status);
    }

    public function testEditingAMissingResourceIsA404(): void
    {
        $this->signInAs(admin: true);
        self::assertSame(404, $this->get('/admin/resources/99')->status);
        self::assertSame(404, $this->post('/admin/resources/99', self::FORM)->status);
    }

    /** @return array<string, mixed> one entry shaped like $_FILES, as a 900 pixel wide PNG */
    private function picture(string $hidden = ''): array
    {
        $path = tempnam(sys_get_temp_dir(), 'hub');
        imagepng(imagecreatetruecolor(900, 600), $path);
        file_put_contents($path, $hidden, FILE_APPEND);

        return ['name' => 'photo.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK];
    }
}
