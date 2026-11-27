<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Review;

use Kikmedia\GroundingPageBundle\Review\Fingerprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FingerprintTest extends TestCase
{
    public function testHasAVersionedFormat(): void
    {
        self::assertMatchesRegularExpression('~^1:[0-9a-f]{64}$~', Fingerprint::of($this->entry(), []));
    }

    #[DataProvider('reviewedEntryFields')]
    public function testChangesWithReviewedEntryFields(string $field, mixed $value): void
    {
        self::assertNotSame(Fingerprint::of($this->entry(), []), Fingerprint::of($this->entry([$field => $value]), []));
    }

    public static function reviewedEntryFields(): iterable
    {
        yield ['title', 'Anders'];
        yield ['entityType', 'Product'];
        yield ['entityTypeCustom', 'Brand'];
        yield ['definition', 'Neu.'];
        yield ['placement', 'Neu.'];
        yield ['distinction', 'Neu.'];
        yield ['coreFacts', serialize([['value' => '2015', 'label' => 'Gegründet']])];
        yield ['sources', serialize([['value' => 'https://example.com/neu', 'label' => 'Bericht']])];
        yield ['relatedPages', serialize(['2', '4'])];
        yield ['addImage', '1'];
        yield ['singleSRC', str_repeat("\x01\xff", 8)];
    }

    public function testIgnoresPublicationAndTechnicalEntryFields(): void
    {
        $changed = $this->entry(['id' => 99, 'alias' => 'x', 'author' => 7, 'published' => 0, 'start' => '1', 'stop' => '2', 'tstamp' => 5, 'sorting' => 9, 'size' => serialize(['1', '', '']), 'claimConformity' => '1', 'lastReviewed' => '1']);

        self::assertSame(Fingerprint::of($this->entry(), []), Fingerprint::of($changed, []));
    }

    public function testRelatedEntriesCountRegardlessOfOrder(): void
    {
        self::assertSame(
            Fingerprint::of($this->entry(['relatedPages' => serialize(['2', '3'])]), []),
            Fingerprint::of($this->entry(['relatedPages' => serialize(['3', '2'])]), [])
        );
    }

    public function testFactOrderCounts(): void
    {
        $facts = [['value' => 'a', 'label' => 'A'], ['value' => 'b', 'label' => 'B']];

        self::assertNotSame(
            Fingerprint::of($this->entry(['coreFacts' => serialize($facts)]), []),
            Fingerprint::of($this->entry(['coreFacts' => serialize(array_reverse($facts))]), [])
        );
    }

    public function testZeroAsAFactValueIsContent(): void
    {
        self::assertNotSame(
            Fingerprint::of($this->entry(['coreFacts' => serialize([['value' => '', 'label' => 'Mängel']])]), []),
            Fingerprint::of($this->entry(['coreFacts' => serialize([['value' => '0', 'label' => 'Mängel']])]), [])
        );
    }

    public function testEmptyValuesAndEmptyRowsDoNotCount(): void
    {
        $empty = $this->entry(['placement' => null, 'coreFacts' => null]);
        $blank = $this->entry(['placement' => '', 'coreFacts' => serialize([['value' => '', 'label' => '']])]);

        self::assertSame(Fingerprint::of($empty, []), Fingerprint::of($blank, []));
    }

    public function testContaoFiveAndSixStorageGiveTheSameResult(): void
    {
        $five = Fingerprint::of(
            $this->entry(['title' => 'M&#38;M', 'definition' => '&#60;b&#62; &#123;&#123;x&#125;&#125;']),
            [$this->element(['text' => '<p>A &#40;B&#41;</p>', 'playerSize' => serialize(['1', '2']), 'newColumn' => ''])]
        );
        $six = Fingerprint::of(
            $this->entry(['title' => 'M&M', 'definition' => '<b> [{]x[}]']),
            [$this->element(['text' => '<p>A (B)</p>', 'jsonData' => json_encode(['playerSize' => serialize(['1', '2'])]), 'otherColumn' => 0])]
        );

        self::assertSame($five, $six);
    }

    public function testValuesMovedIntoJsonDataStillCount(): void
    {
        self::assertSame(
            Fingerprint::of($this->entry(), [$this->element(['playerCaption' => 'Film'])]),
            Fingerprint::of($this->entry(), [$this->element(['jsonData' => '{"playerCaption":"Film"}'])])
        );
    }

    public function testBinaryFileReferencesInElements(): void
    {
        $one = $this->element(['multiSRC' => serialize([str_repeat("\x00\xfe", 8)])]);
        $two = $this->element(['multiSRC' => serialize([str_repeat("\x00\xfd", 8)])]);

        self::assertNotSame(Fingerprint::of($this->entry(), [$one]), Fingerprint::of($this->entry(), [$two]));
    }

    public function testElementContentNestedContentAndOrderCount(): void
    {
        $a = $this->element(['id' => 1, 'text' => 'a']);
        $b = $this->element(['id' => 2, 'text' => 'b']);
        $base = Fingerprint::of($this->entry(), [$a, $b]);

        self::assertNotSame($base, Fingerprint::of($this->entry(), [$b, $a]));
        self::assertNotSame($base, Fingerprint::of($this->entry(), [$a]));
        self::assertNotSame($base, Fingerprint::of($this->entry(), [$a, $this->element(['text' => 'c'])]));
        self::assertNotSame($base, Fingerprint::of($this->entry(), [$a, $b + ['children' => [$this->element(['text' => 'innen'])]]]));
        self::assertNotSame($base, Fingerprint::of($this->entry(), [$a, $this->element(['text' => 'b', 'foreignExtensionField' => 'x'])]));
    }

    public function testHiddenElementsAndTheirChildrenDoNotCount(): void
    {
        $hidden = $this->element(['invisible' => '1', 'children' => [$this->element(['text' => 'innen'])]]);

        self::assertSame(Fingerprint::of($this->entry(), []), Fingerprint::of($this->entry(), [$hidden]));
    }

    public function testTechnicalAndLayoutElementFieldsDoNotCount(): void
    {
        $changed = $this->element(['id' => 8, 'pid' => 9, 'sorting' => 7, 'tstamp' => 6, 'start' => '1', 'stop' => '2', 'cssID' => serialize(['a', 'b']), 'customTpl' => 'x', 'protected' => '1', 'groups' => serialize(['1']), 'size' => serialize(['1', '', '']), 'floating' => 'left', 'fullsize' => '1']);

        self::assertSame(Fingerprint::of($this->entry(), [$this->element()]), Fingerprint::of($this->entry(), [$changed]));
    }

    #[DataProvider('literalAndLive')]
    public function testLiteralTextNeverMatchesLiveCode(string $literal, string $live): void
    {
        self::assertNotSame(
            Fingerprint::of($this->entry(), [$this->element(['text' => $literal])]),
            Fingerprint::of($this->entry(), [$this->element(['text' => $live])])
        );
    }

    public static function literalAndLive(): iterable
    {
        yield 'literal insert tag marker' => ['[{]insert_content::5[}]', '{{insert_content::5}}'];
        yield 'encoded braces' => ['&#123;&#123;insert_content::5&#125;&#125;', '{{insert_content::5}}'];
        yield 'named braces' => ['&lcub;&lcub;date&rcub;&rcub;', '{{date}}'];
        yield 'hexadecimal braces' => ['&#x7B;&#x7B;date&#x7D;&#x7D;', '{{date}}'];
        yield 'double encoded braces' => ['&amp;#123;&amp;#123;date&amp;#125;&amp;#125;', '{{date}}'];
        yield 'one encoded brace' => ['&#123;{date}}', '{{date}}'];
        yield 'escaped markup' => ['<p>&lt;b&gt;</p>', '<p><b></p>'];
        yield 'double escaped markup' => ['<p>&amp;lt;b&amp;gt;</p>', '<p><b></p>'];
        yield 'markup markers' => ['<p>[lt]b[gt]</p>', '<p><b></p>'];
    }

    public function testRowsWithoutAnchorKeepTheirFingerprint(): void
    {
        $faq = $this->element(['type' => 'grounding_page_faq', 'groundingPageItems' => serialize([['value' => 'Ja.', 'label' => 'Wirklich?']])]);

        self::assertSame('1:4e39000409a0468cc21c5d54fbc527657f26009eb69ae9e9bf70b7e93176ca19', Fingerprint::of($this->entry(), [$faq]));
    }

    #[DataProvider('anchors')]
    public function testAnchorDoesNotChangeTheFingerprint(string $anchor): void
    {
        $plain = Fingerprint::of(
            $this->entry(['coreFacts' => $this->rows(), 'sources' => $this->rows()]),
            [$this->element(['groundingPageItems' => $this->rows(), 'children' => [$this->element(['groundingPageItems' => $this->rows()])]])]
        );
        $anchored = Fingerprint::of(
            $this->entry(['coreFacts' => $this->rows(['anchor' => $anchor]), 'sources' => $this->rows(['anchor' => $anchor])]),
            [$this->element(['groundingPageItems' => $this->rows(['anchor' => $anchor]), 'children' => [$this->element(['groundingPageItems' => $this->rows(['anchor' => $anchor])])]])]
        );

        self::assertSame($plain, $anchored);
    }

    public static function anchors(): iterable
    {
        yield 'filled' => ['ein-anker'];
        yield 'empty' => [''];
    }

    public function testRowContentStillCounts(): void
    {
        self::assertNotSame(
            Fingerprint::of($this->entry(['sources' => $this->rows(['anchor' => 'a'])]), []),
            Fingerprint::of($this->entry(['sources' => $this->rows(['anchor' => 'a', 'value' => 'https://example.com/neu'])]), [])
        );
        self::assertNotSame(
            Fingerprint::of($this->entry(), [$this->element(['groundingPageItems' => $this->rows(['anchor' => 'a'])])]),
            Fingerprint::of($this->entry(), [$this->element(['groundingPageItems' => $this->rows(['anchor' => 'a', 'value' => 'anders'])])])
        );
    }

    public function testAnchorsOutsideTheRowListsStillCount(): void
    {
        self::assertNotSame(
            Fingerprint::of($this->entry(), [$this->element(['anchor' => 'a'])]),
            Fingerprint::of($this->entry(), [$this->element(['anchor' => 'b'])])
        );
        self::assertNotSame(
            Fingerprint::of($this->entry(), [$this->element(['otherList' => $this->rows(['anchor' => 'a'])])]),
            Fingerprint::of($this->entry(), [$this->element(['otherList' => $this->rows(['anchor' => 'b'])])])
        );
    }

    public function testFindsHiddenElementsAtAnyDepth(): void
    {
        $hidden = $this->element(['invisible' => '1']);

        self::assertFalse(Fingerprint::hasHiddenElements([]));
        self::assertFalse(Fingerprint::hasHiddenElements([$this->element(['children' => [$this->element(['invisible' => '0'])]])]));
        self::assertTrue(Fingerprint::hasHiddenElements([$hidden]));
        self::assertTrue(Fingerprint::hasHiddenElements([$this->element(['children' => [$this->element(['children' => [$hidden]])]])]));
    }

    private function entry(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'VeloNova',
            'entityType' => 'Organization',
            'entityTypeCustom' => '',
            'definition' => 'Ein Hersteller.',
            'placement' => '',
            'distinction' => '',
            'coreFacts' => serialize([['value' => '2014', 'label' => 'Gegründet']]),
            'sources' => serialize([['value' => 'https://example.com', 'label' => 'Bericht']]),
            'relatedPages' => serialize(['2', '3']),
            'addImage' => '',
            'singleSRC' => null,
        ];
    }

    private function rows(array $additions = []): string
    {
        return serialize([$additions + ['value' => 'Wert', 'label' => 'Name']]);
    }

    private function element(array $overrides = []): array
    {
        return $overrides + ['id' => 1, 'type' => 'text', 'invisible' => '', 'headline' => serialize(['unit' => 'h2', 'value' => '']), 'text' => '<p>Text</p>'];
    }
}
