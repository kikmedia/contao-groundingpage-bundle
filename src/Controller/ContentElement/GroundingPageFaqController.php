<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Kikmedia\GroundingPageBundle\Anchor\PageAnchors;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('grounding_page_faq', category: 'grounding_page')]
class GroundingPageFaqController extends AbstractContentElementController
{
    public function __construct(private readonly PageAnchors $anchors)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $template->items = $this->anchors->assign(
            'content.' . $model->id,
            self::extractItems($model->groundingPageItems),
            RowType::Faq,
            PlainText::isInputEncoded(),
        );

        return $template->getResponse();
    }

    public static function extractItems(mixed $rawItems): array
    {
        $items = (array) StringUtil::deserialize($rawItems, true);

        return array_values(array_filter(
            $items,
            static fn (mixed $item): bool => \is_array($item) && !empty($item['label']) && isset($item['value']) && '' !== $item['value']
        ));
    }
}
