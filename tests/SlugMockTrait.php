<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests;

use Contao\CoreBundle\Slug\Slug;

trait SlugMockTrait
{
    private function mockSlug(): Slug
    {
        $slug = $this->createMock(Slug::class);
        $slug->method('generate')->willReturnCallback(
            static fn (string $text): string => trim((string) preg_replace('~[^a-z0-9]+~', '-', mb_strtolower($text)), '-')
        );

        return $slug;
    }
}
