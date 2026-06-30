<?php

declare(strict_types=1);

namespace RouterBase;

final class Response
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body
    ) {
    }
}
