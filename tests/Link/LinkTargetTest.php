<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Link;

use Kikmedia\GroundingPageBundle\Link\LinkTarget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LinkTargetTest extends TestCase
{
    #[DataProvider('allowed')]
    public function testAllows(string $value): void
    {
        self::assertTrue(LinkTarget::isAllowed($value));
    }

    public static function allowed(): iterable
    {
        foreach (['', 'https://example.com', 'HTTP://example.com', 'mailto:a@example.com', 'tel:+49401', 'files/a.pdf', '/de/seite', 'files/a:b.pdf', '#anker', '{{link_url::12}}'] as $value) {
            yield $value => [$value];
        }
    }

    #[DataProvider('rejected')]
    public function testRejects(string $value): void
    {
        self::assertFalse(LinkTarget::isAllowed($value));
    }

    public static function rejected(): iterable
    {
        yield 'script' => ['javascript:alert(1)'];
        yield 'mixed case' => ['JavaScript:alert(1)'];
        yield 'blanks inside' => [" java\tscript:alert(1)"];
        yield 'control character' => ["\x01javascript:x"];
        yield 'data' => ['data:text/html,x'];
        yield 'vbscript' => ['vbscript:x'];
        yield 'file' => ['file:///etc/passwd'];
    }
}
