<?php

// TODO before the first namespace, which is of the first.

namespace Fixtures\Comments\Allowed {
    // TODO here is allowed.
}

namespace Fixtures\Comments\Other {
    // TODO here is not. // report
    function other(): string
    {
        return namespace\other();
    }
}
