<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Link;

final class FakePages
{
    public static array $pages = [];

    public static function findByIdOrAlias(string $idOrAlias): object|null
    {
        return self::$pages[$idOrAlias] ?? null;
    }
}
