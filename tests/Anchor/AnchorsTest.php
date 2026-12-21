<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Anchor;

use Contao\CoreBundle\Slug\Slug;
use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\AnchorSet;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Tests\SlugMockTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnchorsTest extends TestCase
{
    use SlugMockTrait;

    public function testClaimsStoredAnchorsBeforeGeneratedOnesInAGivenSet(): void
    {
        $anchors = new Anchors($this->mockSlug());
        $rows = [['label' => 'A'], ['label' => 'B', 'anchor' => 'a']];

        self::assertSame(['a-2', 'a'], $anchors->claim(new AnchorSet(), $rows, RowType::Faq, false));

        $set = new AnchorSet();
        $set->claim('a');

        self::assertSame(['a-3', 'a-2'], $anchors->claim($set, $rows, RowType::Faq, false));
    }

    #[DataProvider('manualInput')]
    public function testSanitizesManualInput(string $input, string $expected): void
    {
        self::assertSame($expected, (new Anchors($this->mockSlug()))->sanitize($input));
    }

    public static function manualInput(): iterable
    {
        yield 'hash and spaces' => [' #was kostet ', 'was-kostet'];
        yield 'umlauts keep their case' => ['Über uns_2', 'Ueber-uns_2'];
        yield 'leading digit' => ['2026 Preise', 'id-2026-Preise'];
        yield 'markup' => ['a"><b', 'a-b'];
        yield 'nothing usable' => [' ?! ', ''];
        yield 'too long' => [str_repeat('a', 200), str_repeat('a', 80)];
        yield 'invalid utf-8' => ["ab\xffcd", 'ab-cd'];
    }

    #[DataProvider('labels')]
    public function testBuildsAnAnchorFromTheLabel(string $label, string $expected): void
    {
        self::assertSame($expected, (new Anchors($this->mockSlug()))->fromLabel($label, 'frage'));
    }

    public static function labels(): iterable
    {
        yield 'question' => ['Was kostet das?', 'was-kostet-das'];
        yield 'nothing usable' => ['???', 'frage'];
        yield 'number' => ['2014', 'id-2014'];
        yield 'cut at a whole word' => [str_repeat('wort ', 30), str_repeat('wort-', 15) . 'wort'];
    }

    public function testAsksContaoForAGermanAsciiSlug(): void
    {
        $slug = $this->createMock(Slug::class);
        $slug
            ->expects(self::once())
            ->method('generate')
            ->with('Was?', ['locale' => 'de', 'validChars' => 'a-z0-9'])
            ->willReturn('was')
        ;

        self::assertSame('was', (new Anchors($slug))->fromLabel('Was?', 'frage'));
    }

    public function testNumbersDuplicates(): void
    {
        $set = new AnchorSet();

        self::assertSame(['a', 'a-2', 'a-3', 'a-2-2'], [$set->claim('a'), $set->claim('a'), $set->claim('a'), $set->claim('a-2')]);
    }

    public function testKeepsNumberedDuplicatesWithinTheLimit(): void
    {
        $set = new AnchorSet();
        $long = str_repeat('a', 80);

        $set->claim($long);

        self::assertSame(str_repeat('a', 78) . '-2', $set->claim($long));
    }
}
