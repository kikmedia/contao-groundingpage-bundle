<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Rows;

final class RowsResult
{
    public function __construct(
        public readonly array $rows,
        public readonly array $errors,
    ) {
    }
}
