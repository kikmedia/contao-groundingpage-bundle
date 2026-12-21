<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Routing;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\Model;
use Contao\PageModel;
use Kikmedia\GroundingPageBundle\Routing\ReaderPageAccess;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class ReaderPageAccessTest extends TestCase
{
    public function testAPublicPageIsAccessibleAndListable(): void
    {
        $access = $this->access(false);
        $page = $this->page(['protected' => '', 'robots' => 'index,follow']);

        self::assertTrue($access->isAccessible($page));
        self::assertTrue($access->isListable($page));
    }

    public function testAProtectedPageIsClosedToOutsiders(): void
    {
        $access = $this->access(false);
        $page = $this->page(['protected' => true, 'groups' => ['1'], 'robots' => '']);

        self::assertFalse($access->isAccessible($page));
        self::assertFalse($access->isListable($page));
    }

    public function testAProtectedPageIsOpenToItsMembers(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects(self::atLeastOnce())
            ->method('isGranted')
            ->with(ContaoCorePermissions::MEMBER_IN_GROUPS, ['1'])
            ->willReturn(true);

        self::assertTrue((new ReaderPageAccess($security))->isListable($this->page(['protected' => true, 'groups' => ['1'], 'robots' => ''])));
    }

    #[DataProvider('excludedFromSearch')]
    public function testANoindexPageIsAccessibleButNotListable(string $robots): void
    {
        $access = $this->access(false);
        $page = $this->page(['protected' => '', 'robots' => $robots]);

        self::assertTrue($access->isAccessible($page));
        self::assertFalse($access->isListable($page));
    }

    public static function excludedFromSearch(): iterable
    {
        yield ['noindex,nofollow'];
        yield ['noindex,follow'];
    }

    private function access(bool $granted): ReaderPageAccess
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn($granted);

        return new ReaderPageAccess($security);
    }

    private function page(array $data): PageModel
    {
        $page = $this->getMockBuilder(PageModel::class)->disableOriginalConstructor()->onlyMethods(['loadDetails'])->getMock();
        $page->expects(self::atLeastOnce())->method('loadDetails')->willReturnSelf();

        (new \ReflectionProperty(Model::class, 'arrData'))->setValue($page, $data);

        return $page;
    }
}
