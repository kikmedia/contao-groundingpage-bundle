<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Kikmedia\GroundingPageBundle\Security\GroundingPagePermissions;
use Symfony\Bundle\SecurityBundle\Security;

class SelectionOptionsListener
{
    public function __construct(
        private readonly Security $security,
        private readonly Connection $connection,
    ) {
    }

    #[AsCallback(table: 'tl_grounding_page', target: 'fields.relatedPages.options')]
    public function entries(DataContainer|null $dc = null): array
    {
        return $this->options(
            $this->connection->fetchAllAssociative('SELECT id, pid, title FROM tl_grounding_page WHERE tstamp>0 ORDER BY title'),
            'pid',
            $this->chosen($dc, 'relatedPages'),
            'grounding_page_foreign_entry'
        );
    }

    #[AsCallback(table: 'tl_module', target: 'fields.grounding_page_archives.options')]
    public function archives(DataContainer|null $dc = null): array
    {
        return $this->options(
            $this->connection->fetchAllAssociative('SELECT id, title FROM tl_grounding_page_archive WHERE tstamp>0 ORDER BY title'),
            'id',
            $this->chosen($dc, 'grounding_page_archives'),
            'grounding_page_foreign_archive'
        );
    }

    private function options(array $rows, string $archiveColumn, array $chosen, string $foreignLabel): array
    {
        $options = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            if ($this->security->isGranted(GroundingPagePermissions::EDIT_ARCHIVE, (int) $row[$archiveColumn])) {
                $options[$id] = $row['title'];
            } elseif (\in_array($id, $chosen, true)) {
                $options[$id] = sprintf($GLOBALS['TL_LANG']['MSC'][$foreignLabel], $id);
            }
        }

        return $options;
    }

    private function chosen(DataContainer|null $dc, string $field): array
    {
        return array_map('\intval', StringUtil::deserialize($dc?->getCurrentRecord()[$field] ?? null, true));
    }
}
