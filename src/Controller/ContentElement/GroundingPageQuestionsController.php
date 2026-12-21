<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Kikmedia\GroundingPageBundle\Question\QuestionLinks;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('grounding_page_questions', category: 'grounding_page')]
class GroundingPageQuestionsController extends AbstractContentElementController
{
    public function __construct(private readonly QuestionLinks $links)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $rows = array_values(array_filter(StringUtil::deserialize($model->groundingPageQuestions, true), \is_array(...)));
        ['links' => $links, 'tags' => $tags] = $this->links->resolve($rows, PlainText::isInputEncoded());
        $this->tagResponse($tags);

        if ([] === $links) {
            return new Response();
        }

        $template->questions = $links;

        return $template->getResponse();
    }
}
