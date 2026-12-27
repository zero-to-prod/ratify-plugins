<?php

namespace Tests\Rector\Source\Beside;

// then: TypeScriptHolder::make() instanceof \Tests\Rector\Source\Beside\TypeScript || exit(1)
class TypeScriptHolder
{
    public static function make(): TypeScript
    {
        return new TypeScript();
    }
}

?>
-----
<?php

namespace Tests\Rector\Source\Beside;

// then: TypeScriptHolder::make() instanceof \Tests\Rector\Source\Beside\TypeScript || exit(1)
#[\Spatie\TypeScriptTransformer\Attributes\TypeScript]
class TypeScriptHolder
{
    public static function make(): TypeScript
    {
        return new TypeScript();
    }
}

?>
