<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Content;

use Contao\ContentModel;
use Contao\Controller;
use Contao\Model\Collection;

final class ElementTree
{
    public static function of(Collection|null $elements, bool $visible = true): array
    {
        $tree = [];

        foreach ($elements ?? [] as $element) {
            $shown = $visible && Controller::isVisibleElement($element);
            $tree[] = [$element, $shown];
            array_push($tree, ...self::of(ContentModel::findPublishedByPidAndTable($element->id, 'tl_content'), $shown));
        }

        return $tree;
    }
}
