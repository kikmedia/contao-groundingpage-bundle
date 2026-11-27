<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Tests\Link;

final class FakeFiles
{
    public static array $files = [];

    public static function findByPk(string $idOrUuid): object|null
    {
        return self::$files[$idOrUuid] ?? null;
    }
}
