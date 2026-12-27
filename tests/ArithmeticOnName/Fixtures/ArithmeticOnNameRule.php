<?php

namespace Fixtures\ArithmeticOnNameRule;

function revisions(object $link, int $revision, int $count, array $row): void
{
    $link->revision + 1; // report
    $revision - 1; // report
    $count + 1;
    $revision + $count;
    1 + $revision; // report
    $revision++; // report
    --$link->revision; // report
    $revision += 1; // report
    $link?->revision + 1; // report
    $row['revision'] + 1; // report
    $revision + 0.5; // report
    $revision * 2;
    $revision += $count;
}
