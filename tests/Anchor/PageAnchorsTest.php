<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Anchor;

use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\EntryAnchors;
use Kikmedia\GroundingPageBundle\Anchor\PageAnchors;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Tests\SlugMockTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class PageAnchorsTest extends TestCase
{
    use SlugMockTrait;

    public function testKeepsAnchorsUniqueAcrossThePage(): void
    {
        $anchors = $this->anchors();

        self::assertSame(['x'], $this->assign($anchors, 'content.1', [['label' => 'X', 'value' => '1']]));
        self::assertSame(['x-2'], $this->assign($anchors, 'content.2', [['label' => 'X', 'value' => '1']]));
    }

    public function testGivesTheSameAnchorsForTheSameKey(): void
    {
        $anchors = $this->anchors();
        $rows = [['label' => 'X', 'value' => '1'], ['label' => 'X', 'value' => '2']];

        self::assertSame(['x', 'x-2'], $this->assign($anchors, 'content.1', $rows));
        self::assertSame(['x', 'x-2'], $this->assign($anchors, 'content.1', $rows));
    }

    public function testKeepsStoredAnchorsAndClaimsThemFirst(): void
    {
        $assigned = $this->assign($this->anchors(), 'facts.1', [
            ['label' => 'A', 'value' => '1'],
            ['label' => 'B', 'value' => '2', 'anchor' => 'a'],
            ['label' => 'C', 'value' => '3', 'anchor' => 'Eigene-ID'],
        ]);

        self::assertSame(['a-2', 'a', 'Eigene-ID'], $assigned);
    }

    public function testSanitizesStoredAnchors(): void
    {
        self::assertSame(['a-b'], $this->assign($this->anchors(), 'facts.1', [['label' => 'X', 'value' => '1', 'anchor' => 'a"><b']]));
    }

    public function testKeepsTheOtherValuesOfARow(): void
    {
        $rows = $this->anchors()->assign('facts.1', [3 => ['label' => 'A &#38; B', 'value' => '1']], RowType::Fact, true);

        self::assertSame([3 => ['label' => 'A &#38; B', 'value' => '1', 'anchor' => 'a-b']], $rows);
    }

    public function testStartsOverForTheNextRequest(): void
    {
        $stack = new RequestStack();
        $anchors = $this->pageAnchors($stack);
        $rows = [['label' => 'X', 'value' => '1']];

        $stack->push(Request::create('https://example.com/'));
        $this->assign($anchors, 'content.1', $rows);
        $stack->pop();
        $stack->push(Request::create('https://example.com/'));

        self::assertSame(['x'], $this->assign($anchors, 'content.2', $rows));
    }

    public function testSharesTheAnchorsWithSubrequests(): void
    {
        $stack = new RequestStack();
        $anchors = $this->pageAnchors($stack);
        $rows = [['label' => 'X', 'value' => '1']];

        $stack->push(Request::create('https://example.com/'));
        $this->assign($anchors, 'facts.1', $rows);
        $stack->push(Request::create('https://example.com/_fragment'));

        self::assertSame(['x-2'], $this->assign($anchors, 'content.1', $rows));
    }

    public function testWorksWithoutARequest(): void
    {
        $anchors = $this->pageAnchors(new RequestStack());

        self::assertSame(['x'], $this->assign($anchors, 'content.1', [['label' => 'X', 'value' => '1']]));
    }

    private function anchors(): PageAnchors
    {
        $stack = new RequestStack();
        $stack->push(Request::create('https://example.com/'));

        return $this->pageAnchors($stack);
    }

    private function pageAnchors(RequestStack $stack): PageAnchors
    {
        $anchors = new Anchors($this->mockSlug());

        return new PageAnchors($stack, $anchors, new EntryAnchors($anchors));
    }

    private function assign(PageAnchors $anchors, string $key, array $rows): array
    {
        return array_column($anchors->assign($key, $rows, RowType::Faq, false), 'anchor');
    }
}
