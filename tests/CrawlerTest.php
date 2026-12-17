<?php

declare(strict_types=1);

namespace Tests;

use App\Crawler\HtmlPage;
use App\Crawler\Page;
use App\Crawler\Robots;
use App\Crawler\SafeFetcher;
use App\Crawler\Url;
use App\Crawler\WebsiteReader;
use PHPUnit\Framework\TestCase;

final class CrawlerTest extends TestCase
{
    private const HOME = '<html><head><title>Home | Hope Pantry</title><meta name="description" content="Free food for families."></head>
        <body><a href="/news">News</a><a href="about.html">Who we are</a><a href="/contact#form">Contact</a></body></html>';
    private const CONTACT = '<body><p>Call (804) 555-0142</p><a href="mailto:help@hope.example?subject=Hi">Email</a>
        <p>827 Commerce Street,<br>Petersburg, VA 23803</p></body>';

    public function testFindsDetailsAcrossTheHomeAndContactPages(): void
    {
        $site = new FakeWebsite(['https://hope.example' => self::HOME, 'https://hope.example/contact' => self::CONTACT]);
        $found = $this->read($site, 'https://hope.example');

        self::assertSame([
            'title' => 'Hope Pantry',
            'description' => 'Free food for families.',
            'url' => 'https://hope.example',
            'phone' => '804-555-0142',
            'email' => 'help@hope.example',
            'address' => '827 Commerce Street, Petersburg, VA 23803',
        ], $found['values']);
        self::assertNotContains('https://hope.example/news', $site->opened);
    }

    public function testStaysOnOneSiteAndNeverOpensLocalFiles(): void
    {
        $site = new FakeWebsite(['https://hope.example' => '<a href="https://other.example/contact">Contact</a>
            <a href="file:///etc/passwd">Contact</a><a href="/etc/passwd?contact">Contact</a><a href="ftp://hope.example/contact">Contact</a>
            <a href="http://127.0.0.1/contact">Contact</a><a href="javascript:contact()">Contact</a>']);
        $this->read($site, 'https://hope.example');

        self::assertSame(
            ['https://hope.example/robots.txt', 'https://hope.example', 'https://hope.example/etc/passwd?contact'],
            $site->opened,
        );
    }

    public function testOpensAtMostFivePages(): void
    {
        $links = '';
        $pages = [];
        for ($i = 1; $i <= 20; $i++) {
            $links .= "<a href='/contact-$i'>x</a>";
            $pages["https://hope.example/contact-$i"] = $links;
        }
        $found = $this->read(new FakeWebsite(['https://hope.example' => $links] + $pages), 'https://hope.example');
        self::assertCount(5, $found['pages']);
    }

    public function testRobotsFileIsRespected(): void
    {
        $closed = new FakeWebsite(['https://hope.example/robots.txt' => "User-agent: *\nDisallow: /", 'https://hope.example' => self::HOME]);
        self::assertNull($this->read($closed, 'https://hope.example'));
        self::assertSame(['https://hope.example/robots.txt'], $closed->opened);

        $partly = new FakeWebsite([
            'https://hope.example/robots.txt' => "User-agent: *\nDisallow: /contact",
            'https://hope.example' => self::HOME, 'https://hope.example/contact' => self::CONTACT,
        ]);
        self::assertSame('', $this->read($partly, 'https://hope.example')['values']['phone']);

        $broken = new FakeWebsite(['https://hope.example/robots.txt' => new Page(503), 'https://hope.example' => self::HOME]);
        self::assertNull($this->read($broken, 'https://hope.example'));
    }

    public function testRobotsRules(): void
    {
        $rules = new Robots("User-agent: *\nDisallow: /private\nAllow: /private/hours\nDisallow: /*.pdf$\n\nUser-agent: OtherBot\nDisallow: /", 'PetersburgResourceHub');
        self::assertTrue($rules->allows('/'));
        self::assertFalse($rules->allows('/private/x'));
        self::assertTrue($rules->allows('/private/hours'));
        self::assertFalse($rules->allows('/a/b.pdf'));
        self::assertTrue($rules->allows('/a/b.pdf?x'));

        $named = new Robots("User-agent: Other\nUser-agent: petersburgresourcehub\nDisallow: /a\n\nUser-agent: *\nDisallow: /", 'PetersburgResourceHub');
        self::assertTrue($named->allows('/b'));
        self::assertFalse($named->allows('/a'));
    }

    public function testFollowsARedirectButNotALoop(): void
    {
        $moved = new FakeWebsite([
            'http://hope.example' => new Page(301, '', '', 'https://www.hope.example/'),
            'https://www.hope.example/' => self::HOME,
        ]);
        self::assertSame('Hope Pantry', $this->read($moved, 'http://hope.example')['values']['title']);

        $loop = new FakeWebsite(['https://hope.example' => new Page(302, '', '', 'https://hope.example')]);
        self::assertNull($this->read($loop, 'https://hope.example'));
    }

    public function testFilesThatAreNotWebPagesAreIgnored(): void
    {
        self::assertNull($this->read(new FakeWebsite(['https://hope.example' => new Page(200, '%PDF', 'application/pdf')]), 'https://hope.example'));
        $empty = $this->read(new FakeWebsite(['https://hope.example' => '']), 'https://hope.example');
        self::assertSame('', $empty['values']['title']);
    }

    /** @dataProvider phones */
    public function testPhoneNumbers(string $html, string $expected): void
    {
        self::assertSame($expected, (new HtmlPage("<body>$html</body>", 'https://x.example'))->phone());
    }

    /** @return list<array{string, string}> */
    public static function phones(): array
    {
        return [
            ['Call 804.555.0142 today', '804-555-0142'],
            ['Call +1 804 555 0142', '804-555-0142'],
            ['<a href="tel:+18045550142">Call</a>', '804-555-0142'],
            ['<a href="tel:211">Call</a>', '211'],
            ['<script>var a = "804-555-0142"</script>', ''],
            ['Order 12345-804-555-01429', ''],
            ['Open 2024-2025', ''],
        ];
    }

    public function testOlderTextEncodingIsRead(): void
    {
        $page = new HtmlPage("<title>Jos\xe9's Caf\xe9</title>", 'https://x.example', 'text/html; charset=ISO-8859-1');
        self::assertSame('José\'s Café', $page->name());
    }

    /** @dataProvider joins */
    public function testLinksBecomeFullAddresses(string $link, ?string $expected): void
    {
        self::assertSame($expected, Url::join('https://x.example/a/b?c=d', $link));
    }

    /** @return list<array{string, ?string}> */
    public static function joins(): array
    {
        return [
            ['/contact', 'https://x.example/contact'], ['contact', 'https://x.example/a/contact'],
            ['../contact/', 'https://x.example/contact/'], ['../../../x', 'https://x.example/x'],
            ['?p=1', 'https://x.example/a/b?p=1'], ['//y.example/z', 'https://y.example/z'],
            ['http://y.example', 'http://y.example'], ['#top', null], ['', null],
            ['mailto:a@b.c', null], ['file:///etc/passwd', null], ['javascript:alert(1)', null],
        ];
    }

    /** @dataProvider ips */
    public function testOnlyPublicAddressesAreAllowed(string $ip, bool $allowed): void
    {
        self::assertSame($allowed, SafeFetcher::isPublicIp($ip));
    }

    /** @return list<array{string, bool}> */
    public static function ips(): array
    {
        return [
            ['8.8.8.8', true], ['127.0.0.1', false], ['10.0.0.5', false], ['192.168.1.1', false], ['172.16.0.1', false],
            ['169.254.169.254', false], ['100.64.0.1', false], ['0.0.0.0', false], ['224.0.0.1', false], ['::1', false],
        ];
    }

    public function testRealDownloadsAreLimitedAndPrivateMachinesRefused(): void
    {
        $folder = sys_get_temp_dir() . '/hub-site-' . bin2hex(random_bytes(6));
        mkdir($folder);
        file_put_contents("$folder/index.php", '<?php
            if ($_SERVER["REQUEST_URI"] === "/endless") {
                for ($i = 0; $i < 100; $i++) { echo str_repeat("x", 300000); flush(); usleep(100000); }
                return;
            }
            if ($_SERVER["REQUEST_URI"] === "/moved") { header("Location: /elsewhere"); return; }
            echo "hello from ", $_SERVER["HTTP_USER_AGENT"];');
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", "$folder/index.php"], [2 => ['file', '/dev/null', 'w']], $pipes);
        try {
            $open = new SafeFetcher([$port], static fn (string $ip): bool => $ip === '127.0.0.1');
            for ($try = 0; $try < 50 && $open->fetch("http://127.0.0.1:$port/") === null; $try++) {
                usleep(100_000);
            }
            self::assertSame('hello from PetersburgResourceHub/1.0', $open->fetch("http://127.0.0.1:$port/")?->body);
            self::assertSame(1_000_000, strlen((string) $open->fetch("http://127.0.0.1:$port/endless")?->body));
            self::assertSame('/elsewhere', $open->fetch("http://127.0.0.1:$port/moved")?->location);

            // Same running server, normal rules: every way of writing "this computer" is refused.
            $normal = new SafeFetcher([80, 443, $port]);
            foreach (['127.0.0.1', 'localhost', '2130706433', '0x7f.1', '[::1]'] as $host) {
                self::assertNull($normal->fetch("http://$host:$port/"), $host);
            }
            self::assertNull($open->fetch("file://$folder/index.php"));
            self::assertNull((new SafeFetcher([80, 443], static fn (): bool => true))->fetch("http://127.0.0.1:$port/"));
        } finally {
            proc_terminate($server);
            proc_close($server);
            unlink("$folder/index.php");
            rmdir($folder);
        }
    }

    /** @return array{values: array<string, string>, pages: list<string>}|null */
    private function read(FakeWebsite $site, string $url): ?array
    {
        return (new WebsiteReader($site, pauseMilliseconds: 0))->read($url);
    }
}
