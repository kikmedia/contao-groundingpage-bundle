<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Routing;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\PageModel;
use Symfony\Bundle\SecurityBundle\Security;

class ReaderPageAccess
{
    public function __construct(private readonly Security $security)
    {
    }

    public function isAccessible(PageModel $page): bool
    {
        $page->loadDetails();

        return !$page->protected || $this->security->isGranted(ContaoCorePermissions::MEMBER_IN_GROUPS, $page->groups);
    }

    public function isListable(PageModel $page): bool
    {
        return $this->isAccessible($page) && !str_starts_with((string) $page->robots, 'noindex');
    }
}
