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

$used = function (Store $store) use ($Store) {
    return $store;
};

$nestedParam = function (Store $store) {
    $inner = function ($store) {};
    return $store;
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

$used = function (Store $store) use ($Store) {
    return $store;
};

$nestedParam = function (Store $store) {
    $inner = function ($store) {};
    return $store;
};

?>
