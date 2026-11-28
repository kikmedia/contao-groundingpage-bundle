<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Anchor;

final class AnchorSet
{
    private array $claimed = [];

    public function claim(string $anchor): string
    {
        $candidate = $anchor;

        for ($number = 2; isset($this->claimed[$candidate]); ++$number) {
            $suffix = '-' . $number;
            $candidate = substr($anchor, 0, Anchors::MAX_LENGTH - \strlen($suffix)) . $suffix;
        }

        $this->claimed[$candidate] = true;

        return $candidate;
    }
}
