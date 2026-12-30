<?php

use Pest\Arch\Support\Composer;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PestArch\RuleTests;
use Zerotoprod\Ratify\Ratify;

// What PlantedProject runs, in a process of its own.

$root = (string) getenv('PLANTED_PROJECT');
$define = unserialize((string) file_get_contents("$root/define"));

// Of the lines that run here, for the coverage of the test that started it.
if (($coverage_file = (string) getenv('PLANTED_COVERAGE')) !== '') {
    pcov\start();
    register_shutdown_function(function () use ($coverage_file): void {
        pcov\stop();
        file_put_contents($coverage_file, serialize(pcov\collect(pcov\inclusive, pcov\waiting())));
    });
}

$ClassLoader = Composer::loader();
// Pest looks for calls in every namespace that Composer has, and what this project calls says nothing of what is planted.
foreach (Composer::userNamespaces() as $namespace) {
    // That of the plugins is one of them where they are not below `tests`, and this needs their classes.
    if (! str_starts_with(PestArch::class, "$namespace\\")) {
        $ClassLoader->setPsr4("$namespace\\", []);
    }
}

$ClassLoader->addPsr4('Acme\Planted\\', "$root/src");

$Ratify = new Ratify($root, $define, ['Acme\Planted' => 'src']);

RuleTests::register($Ratify);
PestArch::register($Ratify);
