<?php

namespace Acme\Fixture\Actions\Fixtures\PrimitiveNameRule {
    function take(string $bucket): void {} // report

    function maybe(?string $bucketName): void {} // report

    function version(?string $generation): void {} // report

    function other(string $name, int $bucket): void {}

    class Holds
    {
        private string $bucket = ''; // report

        private string $generation = '';

        public function __construct(private string $bucketName, string $generation) {} // report
    }
}

namespace Acme\Fixture\Models\Fixtures\PrimitiveNameRule {
    function take(string $bucket, string $generation): void {}
}
