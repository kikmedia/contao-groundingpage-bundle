<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\EventListener\DataContainer;

use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Kikmedia\GroundingPageBundle\EventListener\DataContainer\SelectionOptionsListener;
use Kikmedia\GroundingPageBundle\Security\GroundingPagePermissions;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class SelectionOptionsListenerTest extends TestCase
{
    private const ENTRIES = [
        ['id' => 2, 'pid' => 1, 'title' => 'Eigen'],
        ['id' => 20, 'pid' => 2, 'title' => 'Geheim'],
        ['id' => 21, 'pid' => 2, 'title' => 'Fremd'],
    ];

    private const ARCHIVES = [
        ['id' => 1, 'title' => 'Facts'],
        ['id' => 2, 'title' => 'Geheimarchiv'],
        ['id' => 3, 'title' => 'Noch eins'],
    ];

    protected function setUp(): void
    {
        $GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_entry'] = 'Fremder Eintrag %s';
        $GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_archive'] = 'Fremdes Archiv %s';
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_LANG']);
    }

    public function testOffersOnlyEntriesFromAllowedArchives(): void
    {
        self::assertSame([2 => 'Eigen'], $this->listener(self::ENTRIES, [1])->entries());
    }

    public function testKeepsAChosenForeignEntryWithoutItsTitle(): void
    {
        $options = $this->listener(self::ENTRIES, [1])->entries($this->record('relatedPages', ['21', '99']));

        self::assertSame([2 => 'Eigen', 21 => 'Fremder Eintrag 21'], $options);
    }

    public function testOffersEveryEntryToAUserWithAllArchives(): void
    {
        self::assertSame([2 => 'Eigen', 20 => 'Geheim', 21 => 'Fremd'], $this->listener(self::ENTRIES, [1, 2])->entries());
    }

    public function testOffersOnlyAllowedArchives(): void
    {
        self::assertSame([1 => 'Facts'], $this->listener(self::ARCHIVES, [1])->archives());
    }

    public function testKeepsAChosenForeignArchiveWithoutItsTitle(): void
    {
        $options = $this->listener(self::ARCHIVES, [1])->archives($this->record('grounding_page_archives', ['1', '2']));

        self::assertSame([1 => 'Facts', 2 => 'Fremdes Archiv 2'], $options);
    }

    private function listener(array $rows, array $allowed): SelectionOptionsListener
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn($rows);

        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute, mixed $subject = null): bool => GroundingPagePermissions::EDIT_ARCHIVE === $attribute && \in_array($subject, $allowed, true)
        );

        return new SelectionOptionsListener($security, $connection);
    }

    private function record(string $field, array $chosen): DataContainer
    {
        $dc = $this->createMock(DataContainer::class);
        $dc->method('getCurrentRecord')->willReturn([$field => serialize($chosen)]);

        return $dc;
    }
}
