<?php

/**
 * @param  AssetsConfig  $config  the layout
 */
function boot(?AssetsConfig $config): void
{
    $config->load();
}

?>
-----
<?php

/**
 * @param  AssetsConfig  $AssetsConfig  the layout
 */
function boot(?AssetsConfig $AssetsConfig): void
{
    $AssetsConfig->load();
}

?>
