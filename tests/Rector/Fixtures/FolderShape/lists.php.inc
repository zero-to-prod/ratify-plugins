<?php

namespace Acme\Fixture\Listed;

// then: new Everything()
class Everything
{
}

?>
-----
<?php

namespace Acme\Fixture\Listed;

use Tests\Rector\Source\Other\SecondTrait;
use Tests\Rector\Source\FirstTrait;
use Tests\Rector\Source\FirstAttribute;
use Tests\Rector\Source\SecondAttribute;

// then: new Everything()
#[FirstAttribute]
#[SecondAttribute]
class Everything
{
    use FirstTrait;
    use \Tests\Rector\Source\SecondTrait;
    use SecondTrait;
}

?>
