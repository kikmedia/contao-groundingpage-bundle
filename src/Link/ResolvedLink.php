<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Link;

final readonly class ResolvedLink
{
    public function __construct(
        public string $href,
        public string $absolute,
        public bool $external,
        public bool $citable,
    ) {
    }
}
