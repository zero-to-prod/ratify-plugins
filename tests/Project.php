<?php

namespace Tests;

use Composer\InstalledVersions;
use RuntimeException;

/** The project that the tests run in, which is where Composer installed the plugins, wherever these files are. */
final readonly class Project
{
    /**
     * Its folder. This is not InstalledVersions::getRootPackage(), as that is of the Composer loader registered last, and Rector's
     * tests register Rector's own.
     *
     * @throws RuntimeException when Composer did not install the package that the plugins are for
     */
    public static function root(): string
    {
        $installed = array_find(InstalledVersions::getAllRawData(), fn (array $data): bool => isset($data['versions']['zero-to-prod/ratify']))
            ?? throw new RuntimeException('Composer has no project that installed zero-to-prod/ratify.');

        return (string) realpath($installed['root']['install_path']);
    }
}
