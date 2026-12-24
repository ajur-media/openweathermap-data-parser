<?php

namespace Tests\Unit;

use AJUR\OpenWeatherMap\Exception as OWMException;
use AJUR\OpenWeatherMap\Fetcher\CurlFetcher;
use AJUR\OpenWeatherMap\Fetcher\FileGetContentsFetcher;
use PHPUnit\Framework\TestCase;

final class FetcherTest extends TestCase
{
    public function testCurlFetcherRejectsEmptyUrl(): void
    {
        $fetcher = new CurlFetcher();

        $this->expectException(\InvalidArgumentException::class);
        $fetcher->fetch('   ');
    }

    public function testFileGetContentsFetcherRejectsInvalidTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FileGetContentsFetcher(0);
    }

    public function testFileGetContentsFetcherRejectsEmptyUrl(): void
    {
        $fetcher = new FileGetContentsFetcher();

        $this->expectException(\InvalidArgumentException::class);
        $fetcher->fetch('');
    }

    public function testCurlFetcherWrapsTransportErrors(): void
    {
        $fetcher = new CurlFetcher([
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => 1000,
        ]);

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('HTTP request failed:');
        $fetcher->fetch('http://127.0.0.1:1/');
    }
}
