<?php

declare(strict_types=1);

namespace AJUR\Toolkit\Tests\Support;

use Psr\Log\AbstractLogger;

final class TestLogger extends AbstractLogger
{
    /**
     * @var list<array{level: mixed, message: string, context: array}>
     */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'level' => $level,
            'message' => (string)$message,
            'context' => $context,
        ];
    }

    public function lastMessage(): ?string
    {
        $last = end($this->records);

        return $last === false ? null : $last['message'];
    }

    public function count(): int
    {
        return count($this->records);
    }
}
