<?php

namespace Fixtures\Operators;

final class Compares
{
    private int $apiToken = 0;

    public function compare(mixed $token, mixed $other, array $row): void
    {
        $token == $other; // report
        $token != $other; // report
        $token <> $other; // report
        $token === $other; // report
        $token !== $other; // report
        $token .= "a"; // report
        $token &= 1; // report
        $token |= 1; // report
        $token ^= 1; // report
        $token <<= 1; // report
        $token >>= 1; // report
        $token ??= 1; // report
        $token += 1; // report
        $token -= 1; // report
        $token *= 1; // report
        $token /= 1; // report
        $token %= 1; // report
        $token **= 1; // report
        $token++; // report
        --$token; // report
        $this->apiToken < 1; // report
        $row['token'] ?? null; // report
        $other == 1;
        $token = 1;
        ! $token;
    }
}
