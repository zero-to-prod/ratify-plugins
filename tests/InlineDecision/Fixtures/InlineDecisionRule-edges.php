<?php

namespace Acme\Fixture\Actions\DecisionEdges;

readonly class EdgeAction
{
    public function decides(?bool $flag, int $size): object
    {
        if ($flag ?? ($size > 1)) { // report
            return $this;
        }

        if ($n = count(array_filter([$size]))) { // report
            return $this;
        }

        if ((bool) preg_match("/a/", (string) $size)) { // report
            return $this;
        }

        if ($found = $this->asks($flag, $size)) {
            return $this;
        }

        switch ($size > 2) { // report
            case true:
                return $this;
        }

        switch (true) {
            case $size > 3: // report
                return $this;
        }

        match (true) {
            $size > 4 => 1, // report
            default => 2,
        };

        return new class
        {
            public function decides(int $size): bool
            {
                return $size > 5; // report
            }
        };
    }

    public function asks(?bool $flag, int $size): int
    {
        if ($flag ?? false) {
            return 1;
        }

        switch ($size) {
            case 1:
                return 1;
            default:
                return match ($flag) {
                    true => 1,
                    default => 2,
                };
        }
    }
}
