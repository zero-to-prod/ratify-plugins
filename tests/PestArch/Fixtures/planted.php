<?php

use Pest\Arch\Support\Composer;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\Ratify\Architecture;

// What PlantedProject runs, in a process of its own.

enum NoPlantedLayer: string {}

$root = (string) getenv('PLANTED_PROJECT');
[$plugins, $exemptions, $shapes, $rules, $coverage] = unserialize((string) file_get_contents("$root/plugins"));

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

$Architecture = new Architecture($root, NoPlantedLayer::class, 'Acme\Planted', 'src', $shapes, exemptions: $exemptions, plugins: $plugins, rules: $rules, coverage: $coverage);

// Without shapes, every planted folder would be one without a shape.
if ($shapes !== []) {
    PestArch::register($Architecture);
} else {
    foreach (PestArch::tests($Architecture) as $ArchTest) {
        $ArchTest->register($Architecture);
    }
}
