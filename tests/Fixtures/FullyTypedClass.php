<?php

declare(strict_types=1);

namespace App\Services;

class FullyTypedClass
{
    public function greet(string $name): string
    {
        return "Hello, {$name}!";
    }

    public function add(int $a, int $b): int
    {
        return $a + $b;
    }

    public function isEmpty(array $items): bool
    {
        return count($items) === 0;
    }
}
