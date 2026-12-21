<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Question;

use Doctrine\DBAL\Connection;
use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Question\QuestionCatalog;
use Kikmedia\GroundingPageBundle\Review\EntryContentLoader;
use Kikmedia\GroundingPageBundle\Security\GroundingPagePermissions;
use Kikmedia\GroundingPageBundle\Tests\SlugMockTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class QuestionCatalogTest extends TestCase
{
    use SlugMockTrait;

    protected function setUp(): void
    {
        $GLOBALS['TL_LANG']['MSC']['grounding_page_unpublished'] = '%s (offline)';
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_LANG']);
    }

    public function testOffersQuestionsOfAllowedArchivesWithATargetPage(): void
    {
        $catalog = $this->catalog([
            $this->entry(1, 'Eigen'),
            $this->entry(2, 'Fremd', archive: 2),
            $this->entry(3, 'Ohne Ziel', archive: 3, jumpTo: 0),
            $this->entry(4, 'Leer'),
        ], [
            1 => [$this->faq(10, [['label' => 'A?', 'value' => 'a', 'anchor' => 'eigene-id']])],
            2 => [$this->faq(20, [['label' => 'B?', 'value' => 'b']])],
            3 => [$this->faq(30, [['label' => 'C?', 'value' => 'c']])],
            4 => [['id' => 40, 'type' => 'text', 'children' => []]],
        ], [1, 3]);

        self::assertSame(['Eigen' => ['10:eigene-id' => 'A?']], $catalog->options());
    }

    public function testFindsNestedQuestionsAndKeysThemLikeTheirElement(): void
    {
        $group = ['id' => 50, 'type' => 'element_group', 'children' => [
            $this->faq(51, [['label' => 'Was ist das?', 'value' => 'a'], ['label' => 'Ohne Antwort', 'value' => ''], ['label' => 'Was ist das?', 'value' => 'b']]),
        ]];
        $catalog = $this->catalog([$this->entry(1, 'Eigen')], [1 => [$this->faq(10, [['label' => 'Was ist das?', 'value' => 'a']]), $group]], [1]);

        self::assertSame(
            ['Eigen' => ['10:was-ist-das' => 'Was ist das?', '51:was-ist-das' => 'Was ist das?', '51:was-ist-das-2' => 'Was ist das?']],
            $catalog->options()
        );
    }

    public function testMarksUnpublishedEntriesAndTellsEqualTitlesApart(): void
    {
        $items = [['label' => 'A?', 'value' => 'a']];
        $catalog = $this->catalog(
            [$this->entry(1, 'Gleich'), $this->entry(2, 'Gleich', archive: 2, published: 0)],
            [1 => [$this->faq(10, $items)], 2 => [$this->faq(20, $items)]],
            [1, 2],
        );

        self::assertSame(['Gleich (Archiv 1)', 'Gleich (Archiv 2) (offline)'], array_keys($catalog->options()));
    }

    private function entry(int $id, string $title, int $archive = 1, int $jumpTo = 9, int $published = 1): array
    {
        return ['id' => $id, 'pid' => $archive, 'title' => $title, 'published' => $published, 'jumpTo' => $jumpTo, 'archive' => "Archiv $archive"];
    }

    private function faq(int $id, array $items): array
    {
        return ['id' => $id, 'type' => 'grounding_page_faq', 'groundingPageItems' => serialize($items), 'children' => []];
    }

    private function catalog(array $entries, array $elements, array $allowed): QuestionCatalog
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn($entries);

        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute, mixed $subject = null): bool => GroundingPagePermissions::EDIT_ARCHIVE === $attribute && \in_array($subject, $allowed, true)
        );

        $loader = $this->createMock(EntryContentLoader::class);
        $loader->method('load')->willReturnCallback(static fn (int $id): array => ['entry' => [], 'elements' => $elements[$id] ?? []]);

        return new QuestionCatalog($connection, $security, $loader, new Anchors($this->mockSlug()));
    }
}
