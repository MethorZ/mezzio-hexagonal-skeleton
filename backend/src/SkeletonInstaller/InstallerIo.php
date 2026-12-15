<?php

declare(strict_types=1);

namespace SkeletonInstaller;

/**
 * Console input and output used by the installer
 *
 * Keeps OptionalPackages independent of Composer, which provides the real implementation only
 * while the installer runs as a Composer script (see Composer\ComposerIo).
 */
interface InstallerIo
{
    public function write(string $message): void;

    public function ask(string $question, string $default): string;

    public function askConfirmation(string $question, bool $default): bool;
}
