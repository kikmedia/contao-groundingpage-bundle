<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Util;

use Contao\StringUtil;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Review\PublicReview;

final class JsonLdBuilder
{
    private const TYPES_WITH_ADDITIONAL_PROPERTY = [
        'Accommodation', 'AdministrativeArea', 'CivicStructure', 'IndividualProduct', 'Landform', 'LocalBusiness',
        'Place', 'Product', 'ProductGroup', 'ProductModel', 'Residence', 'TouristAttraction', 'Vehicle',
    ];

    private const FLAGS = \JSON_HEX_TAG | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRETTY_PRINT;

    public static function build(GroundingPageModel $entry, string $canonicalUrl, bool $inputEncoded = false): string
    {
        $text = static fn (mixed $value): string => PlainText::decode($value, $inputEncoded);

        $type = 'other' === $entry->entityType ? $entry->entityTypeCustom : $entry->entityType;
        $definition = $text($entry->definition);

        $data = [
            '@context'    => 'https://schema.org',
            '@type'       => $text($type) ?: 'Thing',
            'name'        => $text($entry->title),
            'description' => '' === $definition ? null : $text($entry->title) . ' ' . $definition,
            'url'         => $canonicalUrl,
        ];

        $facts = array_filter((array) StringUtil::deserialize($entry->coreFacts, true));

        if (!empty($facts) && \in_array($data['@type'], self::TYPES_WITH_ADDITIONAL_PROPERTY, true)) {
            $data['additionalProperty'] = array_values(array_filter(array_map(
                static function (array $fact) use ($text): array|null {
                    if (empty($fact['label']) || !isset($fact['value']) || '' === $fact['value']) {
                        return null;
                    }

                    return [
                        '@type' => 'PropertyValue',
                        'name'  => $text($fact['label']),
                        'value' => $text($fact['value']),
                    ];
                },
                $facts
            )));
        }

        $data = array_filter($data, static fn ($value) => null !== $value && '' !== $value && [] !== $value);

        return json_encode($data, self::FLAGS) ?: '{}';
    }

    public static function pageProperties(int|null $modified, array $citations): array
    {
        $data = [];

        if ($modified) {
            $data['dateModified'] = date('Y-m-d', $modified);
        }

        $data['citation'] = array_values(array_map(
            static fn (array $citation): array => ['@type' => 'CreativeWork', 'name' => $citation['name'], 'url' => $citation['url']],
            $citations
        ));

        return array_filter($data);
    }

    public static function reviewProperties(PublicReview $review): array
    {
        return [
            'lastReviewed' => $review->date,
            'reviewedBy'   => ['@type' => $review->reviewerType, 'name' => $review->reviewerName],
        ];
    }

    public static function buildFaqPage(array $items, string $canonicalUrl, bool $inputEncoded = false): string|null
    {
        $text = static fn (mixed $value): string => PlainText::decode($value, $inputEncoded);

        $page = explode('#', $canonicalUrl, 2)[0];

        $questions = array_values(array_filter(array_map(
            static function (array $item) use ($text, $page): array|null {
                if (empty($item['label']) || !isset($item['value']) || '' === $item['value']) {
                    return null;
                }

                $question = [
                    '@type' => 'Question',
                    'name'  => $text($item['label']),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => $text($item['value']),
                    ],
                ];

                if (!empty($item['anchor'])) {
                    $question['url'] = $page . '#' . $item['anchor'];
                }

                return $question;
            },
            $items
        )));

        if (empty($questions)) {
            return null;
        }

        $data = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'url'        => $canonicalUrl,
            'mainEntity' => $questions,
        ];

        return json_encode($data, self::FLAGS) ?: null;
    }
}
