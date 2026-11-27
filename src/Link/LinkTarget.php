<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Link;

final class LinkTarget
{
    private const SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public static function isAllowed(string $value): bool
    {
        $value = (string) preg_replace('~[\x00-\x20]+~', '', $value);

        if (1 !== preg_match('~^([a-z][a-z0-9+.\-]*):~i', $value, $match)) {
            return true;
        }

        return \in_array(strtolower($match[1]), self::SCHEMES, true);
    }
}
