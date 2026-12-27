<?php

use Acme\Values\FolderNameValue;

str_ends_with(haystack: $name, needle: '/');
str_ends_with(needle: '/', haystack: $name);
str_ends_with($name, needle: '/');

?>
-----
<?php

use Acme\Values\FolderNameValue;

FolderNameValue::matches($name);
FolderNameValue::matches($name);
FolderNameValue::matches($name);

?>
