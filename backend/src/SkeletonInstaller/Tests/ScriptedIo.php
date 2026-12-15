<?php

declare(strict_types=1);

namespace SkeletonInstaller\Tests;

use SkeletonInstaller\InstallerIo;

use function implode;
use function str_contains;

/**
 * Answers the installer questions without a terminal and records its output
 */
final class ScriptedIo implements InstallerIo
{
    /** @var list<string> */
    private array $output = [];

    /**
     * @param string $architecture answer to the architecture question ('1' minimal, '2' hexagonal)
     * @param list<string> $acceptedQuestions a package question is confirmed when it contains one of these
     */
    public function __construct(
        private readonly string $architecture,
        private readonly array $acceptedQuestions,
    ) {
    }

    public function write(string $message): void
    {
        $this->output[] = $message;
    }

    public function ask(string $question, string $default): string
    {
        return $this->architecture;
    }

    public function askConfirmation(string $question, bool $default): bool
    {
        foreach ($this->acceptedQuestions as $needle) {
            if (str_contains($question, $needle)) {
                return true;
            }
        }

        return false;
    }

    public function output(): string
    {
        return implode("\n", $this->output);
    }
}
