<?php

namespace App\Listening;

final readonly class Reply
{
    public function __construct(
        public ?string $body,
        public ?string $reason = null,
    ) {}
}
