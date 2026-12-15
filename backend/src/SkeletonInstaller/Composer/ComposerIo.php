<?php

declare(strict_types=1);

namespace SkeletonInstaller\Composer;

use Composer\IO\IOInterface;
use SkeletonInstaller\InstallerIo;

use function is_string;

/**
 * InstallerIo backed by the IO of the running Composer process
 */
final readonly class ComposerIo implements InstallerIo
{
    public function __construct(private IOInterface $io)
    {
    }

    public function write(string $message): void
    {
        $this->io->write($message);
    }

    public function ask(string $question, string $default): string
    {
        $answer = $this->io->ask($question, $default);

        return is_string($answer) ? $answer : $default;
    }

    public function askConfirmation(string $question, bool $default): bool
    {
        return $this->io->askConfirmation($question, $default);
    }
}
