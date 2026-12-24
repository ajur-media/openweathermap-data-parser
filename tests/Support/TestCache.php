<?php

namespace Tests\Support;

use AJUR\OpenWeatherMap\AbstractCache;

final class TestCache extends AbstractCache
{
    /** @var array<string, string> */
    public array $data = [];

    public int $setCalls = 0;

    public function isCached($url)
    {
        return array_key_exists($url, $this->data);
    }

    public function getCached($url)
    {
        return $this->data[$url] ?? false;
    }

    public function setCached($url, $content)
    {
        $this->data[$url] = $content;
        $this->setCalls++;

        return true;
    }
}
