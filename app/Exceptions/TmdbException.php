<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class TmdbException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly string $publicMessage,
        ?Throwable $previous = null,
        public readonly ?int $upstreamStatus = null,
    ) {
        parent::__construct('The TMDB request could not be completed.', 0, $previous);
    }
}
