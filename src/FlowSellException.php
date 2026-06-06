<?php

declare(strict_types=1);

namespace FlowSell\Connect;

final class FlowSellException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly mixed $body = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
