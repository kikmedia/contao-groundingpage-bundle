<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Link;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\FilesModel;
use Contao\PageModel;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class LinkResolver
{
    private const CHECKED_TAGS = '~\{\{(link|link_url|file)::([^:|{}?]+)~i';

    private const FREE_TEXT = '~^[^/?#:\s]*\s~';

    public function __construct(
        private readonly InsertTagParser $parser,
        private readonly ContaoFramework $framework,
        private readonly RequestStack $requestStack,
        private readonly string $uploadPath,
    ) {
    }

    public function resolve(string $stored, bool $inputEncoded): ResolvedLink|null
    {
        $value = trim(PlainText::decode($stored, $inputEncoded));

        $fromTag = str_contains($value, '{{');

        if ($fromTag) {
            $value = $this->replace($value);
        }

        if ('' === $value || 1 === preg_match(self::FREE_TEXT, $value) || !LinkTarget::isAllowed($value)) {
            return null;
        }

        $value = 1 === preg_match('~^www\.~i', $value) ? 'https://' . $value : $value;

        return $this->link($this->encodeBlanks($value), $fromTag || $this->namesATarget($value));
    }

    private function encodeBlanks(string $value): string
    {
        $isPhoneNumber = 0 === strncasecmp($value, 'tel:', 4);

        return preg_replace_callback(
            '~\s~u',
            static fn (array $match): string => $isPhoneNumber ? '' : rawurlencode($match[0]),
            $value,
        ) ?? $value;
    }

    private function namesATarget(string $value): bool
    {
        return 1 === preg_match('~^(?:[a-z][a-z0-9+.\-]*:|[/#?])~i', $value) || str_starts_with($value, $this->uploadPath . '/');
    }

    private function replace(string $value): string
    {
        preg_match_all(self::CHECKED_TAGS, $value, $tags, \PREG_SET_ORDER);

        foreach ($tags as [, $name, $parameter]) {
            $available = 'file' === strtolower($name) ? $this->fileExists($parameter) : $this->isPageVisible($parameter);

            if (!$available) {
                return '';
            }
        }

        $result = trim(html_entity_decode($this->parser->replaceInline($value), \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8'));

        return 1 === preg_match('~\{\{|\}\}|\[\{\]|[<>]~', $result) ? '' : $result;
    }

    private function isPageVisible(string $idOrAlias): bool
    {
        $page = $this->framework->getAdapter(PageModel::class)->findByIdOrAlias($idOrAlias);

        if (null === $page) {
            return 'login' === $idOrAlias || 1 === preg_match('~^https?$~i', $idOrAlias);
        }

        $now = time();

        return $page->published
            && ('' === (string) $page->start || (int) $page->start <= $now)
            && ('' === (string) $page->stop || (int) $page->stop > $now);
    }

    private function fileExists(string $idOrUuid): bool
    {
        return null !== $this->framework->getAdapter(FilesModel::class)->findByPk($idOrUuid);
    }

    private function link(string $value, bool $citable): ResolvedLink
    {
        $request = $this->requestStack->getMainRequest();

        if (1 === preg_match('~^[a-z][a-z0-9+.\-]*:~i', $value)) {
            return new ResolvedLink($value, $value, $this->isForeign($value, $request), $citable);
        }

        if (null === $request) {
            return new ResolvedLink($value, $value, false, $citable);
        }

        if (str_starts_with($value, '//')) {
            return new ResolvedLink($value, $request->getScheme() . ':' . $value, $this->isForeign($value, $request), $citable);
        }

        $path = match (true) {
            str_starts_with($value, '#'), str_starts_with($value, '?') => $request->getBaseUrl() . $request->getPathInfo() . $value,
            str_starts_with($value, '/') => $value,
            default => $request->getBasePath() . '/' . $value,
        };

        return new ResolvedLink($path, $request->getSchemeAndHttpHost() . $path, false, $citable);
    }

    private function isForeign(string $url, Request|null $request): bool
    {
        $host = parse_url($url, \PHP_URL_HOST);

        return \is_string($host) && 0 !== strcasecmp($host, (string) $request?->getHost());
    }
}
