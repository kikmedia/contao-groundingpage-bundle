<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Controller\FrontendModule;

use Contao\Config;
use Contao\ContentModel;
use Contao\Controller;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Date;
use Contao\Input;
use Contao\ModuleModel;
use Contao\StringUtil;
use Kikmedia\GroundingPageBundle\Anchor\PageAnchors;
use Kikmedia\GroundingPageBundle\Check\CheckContextFactory;
use Kikmedia\GroundingPageBundle\Check\ConformityChecks;
use Kikmedia\GroundingPageBundle\Controller\ContentElement\GroundingPageFaqController;
use Kikmedia\GroundingPageBundle\Link\LinkResolver;
use Kikmedia\GroundingPageBundle\Model\GroundingPageArchiveModel;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Review\PublicReview;
use Kikmedia\GroundingPageBundle\Review\ReviewService;
use Kikmedia\GroundingPageBundle\Routing\EntryUrl;
use Kikmedia\GroundingPageBundle\Routing\ReaderPageAccess;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Util\JsonLdBuilder;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Spatie\SchemaOrg\WebPage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsFrontendModule('grounding_page_reader', category: 'grounding_page')]
class GroundingPageReaderController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly ReviewService $reviews,
        private readonly CheckContextFactory $contexts,
        private readonly PageAnchors $anchors,
        private readonly LinkResolver $links,
        private readonly ReaderPageAccess $pageAccess,
    ) {
    }

    public static function getSubscribedServices(): array
    {
        $services = parent::getSubscribedServices();
        $services['contao.image.studio'] = Studio::class;
        $services['contao.routing.response_context_accessor'] = ResponseContextAccessor::class;
        $services['contao.security.token_checker'] = TokenChecker::class;

        return $services;
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $idOrAlias = Input::get('auto_item');

        if (null === $idOrAlias) {
            throw new NotFoundHttpException('Missing auto_item parameter.');
        }

        $archiveIds = StringUtil::deserialize($model->grounding_page_archives, true);
        $entry = GroundingPageModel::findPublishedByIdOrAlias((string) $idOrAlias, $archiveIds);

        if (null === $entry) {
            throw new NotFoundHttpException('Grounding page entry not found.');
        }

        $this->tagResponse('contao.db.tl_grounding_page.' . $entry->id);

        $template->archiveClass = (string) GroundingPageArchiveModel::findById($entry->pid)?->cssClass;
        $template->title = $entry->title;
        $template->entityType = 'other' === $entry->entityType && $entry->entityTypeCustom
            ? $entry->entityTypeCustom
            : $entry->entityType;

        $template->definition = $entry->definition;
        $template->placement = $entry->placement;
        $template->distinction = $entry->distinction;

        $encoded = PlainText::isInputEncoded();
        $template->coreFacts = $this->anchors->assign('facts.' . $entry->id, $this->facts($entry), RowType::Fact, $encoded);
        $template->relatedPages = $this->getRelatedPages($entry);

        $review = $this->review((int) $entry->id);
        $template->review = null === $review ? null : [
            'reviewer' => $review->reviewerName,
            'date'     => Date::parse(Config::get('dateFormat'), strtotime($review->date)),
            'dateIso'  => $review->date,
        ];

        $template->conformityUrl = null !== $review && $entry->claimConformity
            ? $this->conformityUrl((int) $entry->id, $request->getLocale())
            : null;

        $elements = ContentModel::findPublishedByPidAndTable($entry->id, 'tl_grounding_page');
        $template->content = $this->renderContentElements($elements);

        $tree = $this->tree($elements);
        $modified = $this->lastModified($entry, $tree);
        $template->lastModified = $modified ? Date::parse(Config::get('dateFormat'), $modified) : '';
        $template->lastModifiedIso = $modified ? date('Y-m-d', $modified) : '';

        $faqItems = $this->collectFaqItems($tree, $encoded);
        [$sources, $citations] = $this->sources($entry, $encoded);
        $template->sources = $sources;

        $this->describePage(
            JsonLdBuilder::pageProperties($modified, $citations)
            + (null === $review ? [] : JsonLdBuilder::reviewProperties($review))
        );
        $url = $this->getPageModel()?->getAbsoluteUrl(EntryUrl::parameters($entry)) ?? $request->getUri();
        $template->jsonLd = JsonLdBuilder::build($entry, $url, $encoded);
        $template->jsonLdFaq = JsonLdBuilder::buildFaqPage($faqItems, $url, $encoded);

        $template->figure = $entry->addImage && $entry->singleSRC
            ? $this->container->get('contao.image.studio')
                ->createFigureBuilder()
                ->fromUuid($entry->singleSRC)
                ->setSize(StringUtil::deserialize($entry->size) ?: null)
                ->buildIfResourceExists()
            : null;

        return $template->getResponse();
    }

    private function review(int $entryId): PublicReview|null
    {
        $review = $this->reviews->state($entryId)->visibleReview();

        if (
            null !== $review
            && $this->container->get('contao.security.token_checker')->isPreviewMode()
            && $this->reviews->hasHiddenContent($entryId)
        ) {
            return null;
        }

        return $review;
    }

    private function conformityUrl(int $entryId, string $language): string|null
    {
        $results = ConformityChecks::run($this->contexts->create($entryId));

        return ConformityChecks::requiredPassed($results) ? ConformityChecks::statementUrl($language) : null;
    }

    private function describePage(array $properties): void
    {
        $context = $this->container->get('contao.routing.response_context_accessor')->getResponseContext();

        if (!$context?->has(JsonLdManager::class)) {
            return;
        }

        $page = $context->get(JsonLdManager::class)->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->getOrCreate(WebPage::class);

        foreach ($properties as $name => $value) {
            $page->setProperty($name, $value);
        }
    }

    private function tree(\Contao\Model\Collection|null $elements, bool $visible = true): array
    {
        $tree = [];

        foreach ($elements ?? [] as $element) {
            $shown = $visible && Controller::isVisibleElement($element);
            $tree[] = [$element, $shown];
            $children = ContentModel::findPublishedByPidAndTable($element->id, 'tl_content');
            array_push($tree, ...$this->tree($children, $shown));
        }

        return $tree;
    }

    private function lastModified(GroundingPageModel $entry, array $tree): int
    {
        $timestamps = [(int) $entry->tstamp];

        foreach ($tree as [$element]) {
            $timestamps[] = (int) $element->tstamp;
        }

        return max($timestamps);
    }

    private function renderContentElements(\Contao\Model\Collection|null $elements): string
    {
        $buffer = '';

        if (null !== $elements) {
            foreach ($elements as $element) {
                $buffer .= Controller::getContentElement($element);
            }
        }

        return $buffer;
    }

    private function facts(GroundingPageModel $entry): array
    {
        return array_values(array_filter(
            (array) StringUtil::deserialize($entry->coreFacts, true),
            static fn (mixed $fact): bool => \is_array($fact) && !empty($fact['label']) && '' !== (string) ($fact['value'] ?? '')
        ));
    }

    private function sources(GroundingPageModel $entry, bool $encoded): array
    {
        $rows = [];
        $links = [];

        foreach ((array) StringUtil::deserialize($entry->sources, true) as $source) {
            if (!\is_array($source)) {
                continue;
            }

            $link = $this->links->resolve((string) ($source['value'] ?? ''), $encoded);

            if (null === $link && '' === (string) ($source['label'] ?? '') && '' === $this->freeText($source, $encoded)) {
                continue;
            }

            $rows[] = $source;
            $links[] = $link;
        }

        $sources = [];
        $citations = [];

        foreach ($this->anchors->assign('sources.' . $entry->id, $rows, RowType::Source, $encoded) as $index => $row) {
            $link = $links[$index];
            $label = (string) ($row['label'] ?? '');

            $sources[] = [
                'label'    => '' === $label && null === $link ? $this->freeText($row, $encoded) : $label,
                'value'    => (string) $link?->href,
                'external' => (bool) $link?->external,
                'anchor'   => $row['anchor'],
            ];

            if ($link?->citable) {
                $citations[] = ['name' => PlainText::decode($label, $encoded) ?: $link->absolute, 'url' => $link->absolute];
            }
        }

        return [$sources, $citations];
    }

    private function freeText(array $source, bool $encoded): string
    {
        $value = (string) ($source['value'] ?? '');
        $text = trim(PlainText::decode($value, $encoded));

        return 1 === preg_match('~\s~', $text) && !str_contains($text, '{{') ? $value : '';
    }

    private function collectFaqItems(array $tree, bool $encoded): array
    {
        $items = [];

        foreach ($tree as [$element, $visible]) {
            if ('grounding_page_faq' === $element->type && $visible) {
                array_push($items, ...$this->anchors->assign(
                    'content.' . $element->id,
                    GroundingPageFaqController::extractItems($element->groundingPageItems),
                    RowType::Faq,
                    $encoded,
                ));
            }
        }

        return $items;
    }

    private function getRelatedPages(GroundingPageModel $entry): array
    {
        $ids = StringUtil::deserialize($entry->relatedPages, true);

        if (empty($ids)) {
            return [];
        }

        $related = GroundingPageModel::findPublishedMultipleByIds($ids);

        if (null === $related) {
            return [];
        }

        $items = [];

        foreach ($related as $page) {
            $reader = EntryUrl::readerPage($page);

            if (null !== $reader && $this->pageAccess->isAccessible($reader)) {
                $items[] = [
                    'title' => $page->title,
                    'href'  => $reader->getFrontendUrl(EntryUrl::parameters($page)),
                ];
            }
        }

        return $items;
    }
}
