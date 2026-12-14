<?php

namespace XInvoice\Builder;

use Psr\Log\LoggerInterface;

/**
 * Optional PSR-3 logging. Without a logger nothing is written, so the builders never print to stdout.
 */
trait LoggerTrait
{

    /**
     * @var LoggerInterface|null
     */
    private ?LoggerInterface $logger = null;

    /**
     * @return void
     *
     * @param   string  $level
     * @param   string  $message
     */
    protected function log(string $level, string $message): void
    {
        $this->logger?->log($level, $message);
    }
}
