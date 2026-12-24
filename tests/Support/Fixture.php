<?php

namespace Tests\Support;

final class Fixture
{
    public static function get(string $name): string
    {
        $path = __DIR__ . '/../Fixtures/' . $name;
        $content = file_get_contents($path);

        if ($content === false) {
            throw new \RuntimeException('Unable to read fixture: ' . $name);
        }

        return $content;
    }
}
