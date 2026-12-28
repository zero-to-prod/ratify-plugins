<?php

namespace Acme\Fixture\Assets\Fixtures\NamedAfterType {
    class AssetsConfig {}

    class Other {}

    function take(AssetsConfig $config): void {} // report

    function right(AssetsConfig $AssetsConfig): void {}

    function nullable(?AssetsConfig $config): void {} // report

    function withNull(?AssetsConfig $config): void {} // report

    function nullableRight(?AssetsConfig $AssetsConfig): void {}

    function variadic(AssetsConfig ...$configs): void {}

    function scalar(string $config, int|string $value): void {}

    function several(AssetsConfig|Other $config): void {}

    function fullyQualified(Other $item): void {} // report

    class Holds
    {
        public AssetsConfig $settings; // report

        public AssetsConfig $AssetsConfig;

        public string $config2;

        public function __construct(private AssetsConfig $config, public Other $Other, public Other $item) {} // report

        public function run(AssetsConfig $config): void {} // report

        public function self(self $owner): void {}
    }

    abstract class BaseRunner
    {
        public function run(AssetsConfig $config): void {} // report
    }

    class ChildRunner extends BaseRunner
    {
        public function run(AssetsConfig $config): void {}
    }

    class Closures
    {
        public function make(): void
        {
            $fn = function (AssetsConfig $config): void {}; // report
        }
    }
}
