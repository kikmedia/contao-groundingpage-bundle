<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Link;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\FilesModel;
use Contao\PageModel;
use Kikmedia\GroundingPageBundle\Link\LinkResolver;
use Kikmedia\GroundingPageBundle\Tests\ModelMockTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class LinkResolverTest extends TestCase
{
    use ModelMockTrait;

    protected function setUp(): void
    {
        FakePages::$pages = [
            '12' => $this->page([]),
            '13' => $this->page(['published' => '']),
            '14' => $this->page(['start' => (string) (time() + 3600)]),
            '15' => $this->page(['stop' => (string) (time() - 3600)]),
        ];
        FakeFiles::$files = ['vorhanden' => new \stdClass()];
    }

    #[DataProvider('targets')]
    public function testResolvesATarget(string $stored, string|null $replaced, string $href, string $absolute, bool $external): void
    {
        $link = $this->resolver($replaced)->resolve($stored, false);

        self::assertNotNull($link);
        self::assertSame($href, $link->href);
        self::assertSame($absolute, $link->absolute);
        self::assertSame($external, $link->external);
    }

    public static function targets(): iterable
    {
        yield 'foreign address' => ['https://other.test/a?b=1&c=2', null, 'https://other.test/a?b=1&c=2', 'https://other.test/a?b=1&c=2', true];
        yield 'own address' => ['https://EXAMPLE.com/a', null, 'https://EXAMPLE.com/a', 'https://EXAMPLE.com/a', false];
        yield 'relative file' => ['files/a.pdf', null, '/files/a.pdf', 'https://example.com/files/a.pdf', false];
        yield 'rooted path' => ['/de/a', null, '/de/a', 'https://example.com/de/a', false];
        yield 'foreign host without scheme' => ['//other.test/a', null, '//other.test/a', 'https://other.test/a', true];
        yield 'fragment of this page' => ['#sitz', null, '#sitz', 'https://example.com/fakt/velonova#sitz', false];
        yield 'mail' => ['mailto:a@example.com', null, 'mailto:a@example.com', 'mailto:a@example.com', false];
        yield 'page' => ['{{link_url::12}}', '/de/a?x=1&amp;y=2', '/de/a?x=1&y=2', 'https://example.com/de/a?x=1&y=2', false];
        yield 'page with a flag' => ['{{link_url::12|urlattr}}', 'de/a', '/de/a', 'https://example.com/de/a', false];
        yield 'page on another domain' => ['{{link_url::12}}', 'https://other.test/a', 'https://other.test/a', 'https://other.test/a', true];
        yield 'file' => ['{{file::vorhanden}}', 'files/a.pdf', '/files/a.pdf', 'https://example.com/files/a.pdf', false];
        yield 'news' => ['{{news_url::3}}', '/news/drei', '/news/drei', 'https://example.com/news/drei', false];
        yield 'address without a scheme' => ['www.other.test/a', null, 'https://www.other.test/a', 'https://www.other.test/a', true];
        yield 'own address without a scheme' => ['WWW.example.com', null, 'https://WWW.example.com', 'https://WWW.example.com', true];
        yield 'file name with blanks' => ['files/Mein Bericht.pdf', null, '/files/Mein Bericht.pdf', 'https://example.com/files/Mein Bericht.pdf', false];
    }

    #[DataProvider('unusable')]
    public function testResolvesNothing(string $stored, string $replaced): void
    {
        self::assertNull($this->resolver($replaced)->resolve($stored, false));
    }

    public static function unusable(): iterable
    {
        yield 'empty' => ['  ', ''];
        yield 'script' => ['javascript:alert(1)', 'javascript:alert(1)'];
        yield 'free text' => ['Handelsregister Hamburg HRB 123', ''];
        yield 'free text with a slash' => ['Seite 4/5', ''];
        yield 'address with trailing text' => ['www.other.test Seite 4', ''];
        yield 'nothing replaced' => ['{{news_url::99}}', ''];
        yield 'script from a tag' => ['{{env::x}}', 'javascript:x'];
        yield 'encoded script from a tag' => ['{{env::x}}', 'javascript&#58;x'];
        yield 'markup from a tag' => ['{{link::12}}', '<a href="/de/a">A</a>'];
        yield 'unpublished page' => ['{{link_url::13}}', '/de/b'];
        yield 'page not yet visible' => ['{{link_url::14}}', '/de/c'];
        yield 'page no longer visible' => ['{{LINK_URL::15}}', '/de/d'];
        yield 'missing page' => ['{{link_url::99}}', '/'];
        yield 'hidden page next to a visible one' => ['{{link_url::12}}{{link_url::13}}', '/de/a'];
        yield 'missing file' => ['{{file::fehlt}}', 'files/a.pdf'];
        yield 'tag left over' => ['{{unbekannt}}', '{{unbekannt}}'];
        yield 'encoded tag left over' => ['{{unbekannt}}', '&#123;&#123;unbekannt&#125;&#125;'];
    }

    public function testDecodesStoredInput(): void
    {
        $link = $this->resolver(null)->resolve('https://other.test/?a&#61;1', true);

        self::assertSame('https://other.test/?a=1', $link?->href);
    }

    public function testKeepsTheBasePathOfASubdirectoryInstallation(): void
    {
        $request = Request::create('https://example.com/web/index.php/fakt', 'GET', [], [], [], [
            'SCRIPT_NAME' => '/web/index.php',
            'SCRIPT_FILENAME' => '/var/www/web/index.php',
        ]);

        $link = $this->resolver(null, $request)->resolve('files/a.pdf', false);

        self::assertSame('/web/files/a.pdf', $link?->href);
        self::assertSame('https://example.com/web/files/a.pdf', $link?->absolute);
    }

    private function resolver(string|null $replaced, Request|null $request = null): LinkResolver
    {
        $parser = $this->createMock(InsertTagParser::class);
        $parser->method('replaceInline')->willReturn((string) $replaced);

        $framework = $this->createMock(ContaoFramework::class);
        $framework->method('getAdapter')->willReturnCallback(static fn (string $class): Adapter => new Adapter(match ($class) {
            PageModel::class => FakePages::class,
            FilesModel::class => FakeFiles::class,
        }));

        $stack = new RequestStack();
        $stack->push($request ?? Request::create('https://example.com/fakt/velonova?x=1'));

        return new LinkResolver($parser, $framework, $stack);
    }

    private function page(array $data): object
    {
        return $this->mockModel(PageModel::class, $data + ['published' => '1', 'start' => '', 'stop' => '']);
    }
}
