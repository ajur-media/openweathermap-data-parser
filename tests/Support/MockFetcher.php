<?php

namespace Tests\Support;

use AJUR\OpenWeatherMap\Fetcher\FetcherInterface;

final class MockFetcher implements FetcherInterface
{
    public int $calls = 0;

    public ?string $lastUrl = null;

    private mixed $response;

    public function __construct(mixed $response)
    {
        $this->response = $response;
    }

    public function fetch($url)
    {
        $this->calls++;
        $this->lastUrl = (string)$url;

        $response = $this->response;

        if (is_array($response)) {
            if ($response === []) {
                throw new \RuntimeException('MockFetcher response queue is empty.');
            }
            $response = array_shift($this->response);
        }

        if ($response instanceof \Throwable) {
            throw $response;
        }

        return $response;
    }
}
