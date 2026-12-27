<?php

namespace Acme\Fixture\Actions\Fixtures {

    use Acme\Fixture\Rules\GrantsOrdersRule;
    use Acme\Fixture\Values\RevisionValue;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    readonly class DecidingAction
    {
        public function __construct(private GrantsOrdersRule $GrantsOrdersRule) {}

        public function decides(string $name, int $size, Carbon $Carbon, ?RevisionValue $Revision): bool
        {
            if ($size > 10) { // report
                return false;
            } elseif ($name === 'a') { // report
                return false;
            }

            if ($Revision !== null && ! str_starts_with($name, 'a')) { // report
                return false;
            }

            if (str_contains($name, 'a') === true) { // report
                return false;
            }

            if ($Carbon->isPast()) { // report
                return false;
            }

            if (Str::startsWith($name, 'a')) { // report
                return false;
            }

            $label = $size === 1 ? 'one' : 'many'; // report
            $isText = $label === $name; // report
            $isLong = $Revision !== null
                || strlen($name) > 5; // report

            if ($isText || $isLong) {
                return true;
            }

            return $size < 5; // report
        }

        /** @param  list<string>  $names */
        public function asks(string $scopes, bool $flag, array $names, ?RevisionValue $Revision, RevisionValue $to): bool
        {
            if ($flag || $names === [] || $scopes === '') {
                return false;
            }

            if (null !== $Revision && $Revision->isAfter($to)) {
                return false;
            }

            if (isset($names[1]) || ($this->GrantsOrdersRule)($scopes)) {
                return false;
            }

            do {
                $names = array_filter($names, fn (string $name): bool => $name !== $scopes);
            } while (count($names) > 10);

            $length = strlen($scopes);
            $isGranted = ($this->GrantsOrdersRule)($scopes.$length);

            return ! $isGranted;
        }
    }
}

namespace Acme\Fixture\Http\Controllers\Fixtures {

    readonly class DecidingController
    {
        public function __invoke(string $state, ?string $code): void
        {
            abort_if($code === null, 404);
            abort_unless(hash_equals($state, $code), 403); // report
        }
    }
}

namespace Acme\Fixture\Values\Fixtures {

    readonly class DecidingValue
    {
        public function isLong(string $name): bool
        {
            return strlen($name) > 5;
        }
    }
}
