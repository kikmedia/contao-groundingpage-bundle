<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Rows;

use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Rows\RowsNormalizer;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Tests\SlugMockTrait;
use PHPUnit\Framework\TestCase;

class RowsNormalizerTest extends TestCase
{
    use SlugMockTrait;

    public function testTrimsDropsEmptyRowsAndFillsAnchors(): void
    {
        $result = $this->normalizer()->normalise([
            ['label' => ' Erste? ', 'value' => " Zeile 1\nZeile 2 ", 'anchor' => ''],
            ['label' => '', 'value' => '', 'anchor' => 'nur-id'],
            ['label' => 'Erste?', 'value' => 'b', 'anchor' => ''],
            ['label' => 'Dritte', 'value' => '', 'anchor' => '#Mein Anker'],
        ], RowType::Faq, false);

        self::assertSame([
            ['value' => "Zeile 1\nZeile 2", 'label' => 'Erste?', 'anchor' => 'erste'],
            ['value' => 'b', 'label' => 'Erste?', 'anchor' => 'erste-2'],
            ['value' => '', 'label' => 'Dritte', 'anchor' => 'Mein-Anker'],
        ], $result->rows);
        self::assertSame([], $result->errors);
    }

    public function testKeepsAChosenQuestionWithoutAnAnchor(): void
    {
        $result = $this->normalizer()->normalise([
            ['value' => ' 11:was-ist-das ', 'label' => ' Kurz ', 'anchor' => 'x'],
            ['value' => '13:Eigene_ID', 'label' => ''],
            ['value' => '', 'label' => 'ohne Auswahl'],
            ['value' => '11', 'label' => ''],
            ['value' => '11:a b', 'label' => ''],
        ], RowType::Question, false);

        self::assertSame([
            ['value' => '11:was-ist-das', 'label' => 'Kurz'],
            ['value' => '13:Eigene_ID', 'label' => ''],
        ], $result->rows);
        self::assertSame([], $result->errors);
    }

    public function testUsesOneKindOfLineBreak(): void
    {
        $rows = $this->normalizer()->normalise([['label' => 'a', 'value' => "eins\r\nzwei\rdrei"]], RowType::Faq, false)->rows;

        self::assertSame("eins\nzwei\ndrei", $rows[0]['value']);
    }

    public function testClaimsEnteredAnchorsBeforeGeneratedOnes(): void
    {
        $rows = $this->normalizer()->normalise([
            ['label' => 'A', 'value' => '1'],
            ['label' => 'B', 'value' => '2', 'anchor' => 'a'],
        ], RowType::Fact, false)->rows;

        self::assertSame(['a-2', 'a'], array_column($rows, 'anchor'));
    }

    public function testNamesRowsWithoutALabelAfterTheirKind(): void
    {
        $rows = $this->normalizer()->normalise([['label' => '', 'value' => 'https://example.com']], RowType::Source, false)->rows;

        self::assertSame('quelle', $rows[0]['anchor']);
    }

    public function testBuildsTheAnchorFromTheDecodedLabel(): void
    {
        $rows = $this->normalizer()->normalise([['label' => 'A &#38; B', 'value' => '1']], RowType::Fact, true)->rows;

        self::assertSame('a-b', $rows[0]['anchor']);
        self::assertSame('A &#38; B', $rows[0]['label']);
    }

    public function testReportsADisguisedScriptSource(): void
    {
        $result = $this->normalizer()->normalise([
            ['label' => 'x', 'value' => 'javascript&#58;alert&#40;1&#41;'],
            ['label' => 'y', 'value' => 'data:text/html,y'],
        ], RowType::Source, true);

        self::assertSame(['link_scheme'], $result->errors);
    }

    public function testChecksLinksOnlyForSources(): void
    {
        $result = $this->normalizer()->normalise([['label' => 'x', 'value' => 'javascript:ist hier Text']], RowType::Fact, false);

        self::assertSame([], $result->errors);
    }

    public function testKeepsTheFlagsOfTheFormerInput(): void
    {
        $rows = $this->normalizer()->normalise([
            ['label' => 'A', 'value' => '1', 'default' => '1', 'group' => '', 'other' => 'x'],
            ['label' => '', 'value' => '', 'group' => '1'],
        ], RowType::Faq, false)->rows;

        self::assertSame([['value' => '1', 'label' => 'A', 'anchor' => 'a', 'default' => '1']], $rows);
    }

    public function testIgnoresInputThatIsNoRow(): void
    {
        $rows = $this->normalizer()->normalise([null, 'x', ['label' => ['a'], 'value' => 'b']], RowType::Faq, false)->rows;

        self::assertSame([['value' => 'b', 'label' => '', 'anchor' => 'frage']], $rows);
    }

    private function normalizer(): RowsNormalizer
    {
        return new RowsNormalizer(new Anchors($this->mockSlug()));
    }
}
