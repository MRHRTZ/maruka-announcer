<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Thrown when YouTube Music cannot be reached or refuses our request
 * (rate limit, IP block, network/DNS failure, ...), as opposed to "no results".
 */
class YtMusicUnavailableException extends RuntimeException
{
    public ?int $httpStatus;

    public function __construct(string $message = '', ?int $httpStatus = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
    }
}
