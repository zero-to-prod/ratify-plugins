<?php

namespace Acme\Actions;

function everyCall(array $data): array
{
    return [json_encode($data), json_encode($data, JSON_PRETTY_PRINT), json_encode(flags: 0, value: $data)];
}

?>
-----
<?php

namespace Acme\Actions;

use Vendor\Json;

function everyCall(array $data): array
{
    return [Json::encode($data), Json::encode($data, JSON_PRETTY_PRINT), Json::encode($data, 0)];
}

?>
