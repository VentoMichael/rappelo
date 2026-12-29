<?php

namespace App\Support;

/**
 * One line of the launch checklist: done, to do before selling, or advice.
 */
final readonly class LaunchCheck
{
    public function __construct(
        public string $group,
        public string $label,
        public bool $passes,
        public string $help,
        public bool $isBlocking = true,
    ) {}
}
