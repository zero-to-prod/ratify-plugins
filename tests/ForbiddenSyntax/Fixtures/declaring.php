<?php

namespace Fixtures\ForbiddenSyntaxDeclaring {
    final class One
    {
        public function decide(int $size): int
        {
            return match ($size) { // report
                default => 1,
            };
        }
    }
}

namespace Fixtures\ForbiddenSyntaxDeclaringAllowed {
    final class Two
    {
        public function decide(int $size): int
        {
            return match ($size) {
                default => 1,
            };
        }
    }
}
