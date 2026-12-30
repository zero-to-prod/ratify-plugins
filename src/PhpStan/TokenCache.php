<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpToken;

/**
 * The tokens of the files that rules have read, kept for one run.
 *
 * @internal
 */
final class TokenCache
{
    /** The files that are kept, as a run reads each file for each rule and there may be many. */
    private const int limit = 32;

    /** @var array<string, array{hash: string, tokens: array<PhpToken>}> */
    private array $tokens = [];

    /** @return array<PhpToken> */
    public function tokens(string $file): array
    {
        $path = realpath($file) ?: $file;
        $contents = (string) file_get_contents($path);
        $hash = md5($contents);
        $entry = $this->tokens[$path] ?? null;

        if ($entry !== null && $entry['hash'] === $hash) {
            unset($this->tokens[$path]);
            $this->tokens[$path] = $entry;

            return $entry['tokens'];
        }

        $tokens = PhpToken::tokenize($contents);
        $this->tokens[$path] = ['hash' => $hash, 'tokens' => $tokens];

        if (count($this->tokens) > self::limit) {
            array_shift($this->tokens);
        }

        return $tokens;
    }
}
