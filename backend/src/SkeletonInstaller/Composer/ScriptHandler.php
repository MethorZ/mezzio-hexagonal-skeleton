<?php

declare(strict_types=1);

namespace SkeletonInstaller\Composer;

use Composer\Factory;
use Composer\Script\Event;
use RuntimeException;
use SkeletonInstaller\OptionalPackages;

use function dirname;
use function realpath;

/**
 * Composer script entry point (`composer run-script setup-installer`, run by setup.sh)
 *
 * Composer is not a dependency of the skeleton: its classes exist only inside the running
 * Composer process, so this adapter is the only installer code that references them.
 */
final class ScriptHandler
{
    public static function install(Event $event): void
    {
        // The project root is the directory of the root composer.json. getComposerFile() is
        // relative ("composer.json"), and the project name derives from the directory name.
        $composerFile = realpath(Factory::getComposerFile());
        if ($composerFile === false) {
            throw new RuntimeException('Cannot locate the root composer.json');
        }
        $projectRoot = dirname($composerFile);

        (new OptionalPackages(new ComposerIo($event->getIO()), $projectRoot))->run();
    }
}
