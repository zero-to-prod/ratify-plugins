<?php

namespace Fixtures\ForbiddenClassDeclaring {
    final class One
    {
        public function run(): void
        {
            \Illuminate\Support\Facades\DB::table('users'); // report
        }
    }
}

namespace Fixtures\ForbiddenClassDeclaringAllowed {
    final class Two
    {
        public function run(): void
        {
            \Illuminate\Support\Facades\DB::table('users');
        }
    }
}
