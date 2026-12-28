<?php

namespace Fixtures\AttributeDescription {
    use Attribute;

    /** Describes the attribute. */ // report
    #[Attribute]
    final readonly class Described
    {
        /** @param  string  $description */
        public function __construct(public string $description) {}
    }
}

namespace Fixtures\AttributeDescriptionPlain {
    /** A class that is not an attribute. */
    final readonly class Plain
    {
    }
}

namespace Fixtures\AttributeDescriptionAnonymous {
    function create(): object
    {
        return new class {};
    }
}
