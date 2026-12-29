<?php

$taken = function (Store $store, Store $Store) {
    return $store;
};

$variadic = function (Store ...$stores) {
    return $stores;
};

$nested = function (Store $store) {
    return fn () => $store;
};

$self = function (self $self) {
    return $self;
};

?>
-----
<?php

$taken = function (Store $store, Store $Store) {
    return $store;
};

$variadic = function (Store ...$stores) {
    return $stores;
};

$nested = function (Store $store) {
    return fn () => $store;
};

$self = function (self $self) {
    return $self;
};

?>
