<?php

namespace Tests\Unit;

use AJUR\OpenWeatherMap;
use AJUR\OpenWeatherMap\Exception as OWMException;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixture;
use Tests\Support\MockFetcher;
use Tests\Support\TestCache;

final class OpenWeatherMapTest extends TestCase
{
    public function testConstructorRequiresNonEmptyApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OpenWeatherMap('');
    }

    public function testConstructorRejectsWhitespaceApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OpenWeatherMap('   ', new MockFetcher(''));
    }

    public function testSetApiKeyRejectsEmptyValue(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(''));

        $this->expectException(\InvalidArgumentException::class);
        $owm->setApiKey('');
    }

    public function testConstructorAcceptsFetcherAndCache(): void
    {
        $fetcher = new MockFetcher(Fixture::get('current_weather.xml'));
        $cache = new TestCache();
        $owm = new OpenWeatherMap('key', $fetcher, $cache, 600);
        $weather = $owm->getWeather('Berlin', 'metric');

        $this->assertSame(536203, $weather->city->id);
        $this->assertSame('Sankt-Peterburg', $weather->city->name);
        $this->assertSame(1, $fetcher->calls);
    }

    public function testConstructorRejectsInvalidCache(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OpenWeatherMap('key', new MockFetcher(''), new \stdClass());
    }

    public function testGetWeatherParsesXmlResponse(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(Fixture::get('current_weather.xml')));
        $weather = $owm->getWeather('Berlin', 'metric');

        $this->assertEqualsWithDelta(1.5, $weather->temperature->getValue(), 0.001);
        $this->assertSame(536203, $weather->city->id);
        $this->assertSame('RU', $weather->city->country);
        $this->assertEqualsWithDelta(120.0, $weather->wind->direction->getValue(), 0.001);
        $this->assertSame('01d', $weather->weather->icon);
        $this->assertSame('2024-12-24T12:00:00+00:00', $weather->lastUpdate->format('c'));
    }

    public function testGetWeatherGroupParsesJsonResponse(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(Fixture::get('weather_group.json')));
        $group = $owm->getWeatherGroup([536203], 'metric');

        $items = iterator_to_array($group);
        $this->assertCount(1, $items);
        $this->assertArrayHasKey(536203, $items);
        $this->assertEqualsWithDelta(1.5, $items[536203]->temperature->getValue(), 0.001);
    }

    public function testGetWeatherForecastParsesXmlResponse(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(Fixture::get('forecast.xml')));
        $forecast = $owm->getWeatherForecast('Berlin', 'metric', 'en', '', 1);

        $items = iterator_to_array($forecast);
        $this->assertCount(1, $items);
        $this->assertSame('Sankt-Peterburg', $forecast->city->name);
        $this->assertEqualsWithDelta(1.5, $items[0]->temperature->getValue(), 0.001);
        $this->assertSame('clear sky', (string)$items[0]->weather);
    }

    public function testGetWeatherHistoryParsesJsonResponse(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(Fixture::get('weather_history.json')));
        $history = $owm->getWeatherHistory('Berlin', new \DateTime('@1735000000'));

        $items = iterator_to_array($history);
        $this->assertCount(2, $items);
        $this->assertEqualsWithDelta(0.1, $history->calctime, 0.001);
        $this->assertEqualsWithDelta(1.5, $items[0]->temperature->getValue(), 0.001);
        $this->assertSame('0.5 3h', $items[0]->precipitation->getFormatted());
        $this->assertSame('0', $items[1]->precipitation->getFormatted());
    }

    public function testCurrentUVIndexParsesJsonResponse(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(Fixture::get('uv_index.json')));
        $uv = $owm->getCurrentUVIndex(59.9, 30.3);

        $this->assertEqualsWithDelta(0.5, $uv->uvIndex, 0.001);
        $this->assertSame('2024-12-24T12:00:00+00:00', $uv->time->format('c'));
    }

    public function testUVIndexAcceptsDateTimeImmutableAndConvertsToUtcWithoutMutating(): void
    {
        $fetcher = new MockFetcher(Fixture::get('uv_index.json'));
        $owm = new OpenWeatherMap('key', $fetcher);
        $dateTime = new \DateTimeImmutable('2024-12-24T12:00:00+03:00');

        $owm->getUVIndex(59.9, 30.3, $dateTime, 'hour');

        $this->assertStringContainsString('/2024-12-24T09Z.json', (string)$fetcher->lastUrl);
        $this->assertSame('+03:00', $dateTime->getTimezone()->getName());
    }

    public function testEmptyResponseThrowsOWMException(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(''));

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('empty response');
        $owm->getWeather('Berlin');
    }

    public function testInvalidJsonThrowsOWMException(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher('not-json'));

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('invalid json object');
        $owm->getWeatherGroup([536203]);
    }

    public function testNonObjectJsonThrowsOWMException(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher('null'));

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('expected an object');
        $owm->getWeatherGroup([536203]);
    }

    public function testApiErrorJsonPreservesMessageAndCode(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher('{"cod":"404","message":"city not found"}'));

        try {
            $owm->getWeatherGroup([536203]);
            $this->fail('Expected OWMException was not thrown.');
        } catch (OWMException $e) {
            $this->assertSame(404, $e->getCode());
            $this->assertStringContainsString('city not found', $e->getMessage());
        }
    }

    public function testXmlErrorResponsePreservesOwmCode(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher('{"cod":"401","message":"Invalid API key"}'));

        try {
            $owm->getWeather('Berlin');
            $this->fail('Expected OWMException was not thrown.');
        } catch (OWMException $e) {
            $this->assertSame(401, $e->getCode());
            $this->assertStringContainsString('Invalid API key', $e->getMessage());
        }
    }

    public function testMalformedXmlRestoresLibxmlState(): void
    {
        $previous = libxml_use_internal_errors(false);
        $owm = new OpenWeatherMap('key', new MockFetcher('<broken'));

        try {
            $owm->getWeather('Berlin');
            $this->fail('Expected OWMException was not thrown.');
        } catch (OWMException $e) {
            $this->assertStringContainsString('Unknown fatal error', $e->getMessage());
        } finally {
            $restored = libxml_use_internal_errors();
            libxml_use_internal_errors($previous);
        }

        $this->assertFalse($restored);
    }

    public function testFetcherReturningNonStringThrowsOWMException(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher(false));

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('Fetcher returned an invalid response');
        $owm->getRawWeatherData('Berlin');
    }

    public function testHistoryApiErrorThrowsOWMException(): void
    {
        $owm = new OpenWeatherMap('key', new MockFetcher('{"cod":"404","message":"city not found"}'));

        try {
            $owm->getWeatherHistory('Berlin', new \DateTime('@1735000000'));
            $this->fail('Expected OWMException was not thrown.');
        } catch (OWMException $e) {
            $this->assertSame(404, $e->getCode());
            $this->assertStringContainsString('city not found', $e->getMessage());
        }
    }

    public function testCacheStoresAndReusesResponse(): void
    {
        $fetcher = new MockFetcher(Fixture::get('current_weather.xml'));
        $cache = new TestCache();
        $owm = new OpenWeatherMap('key', $fetcher, $cache);

        $first = $owm->getRawWeatherData('Berlin');
        $this->assertFalse($owm->wasCached());

        $second = $owm->getRawWeatherData('Berlin');
        $this->assertTrue($owm->wasCached());
        $this->assertSame($first, $second);
        $this->assertSame(1, $fetcher->calls);
        $this->assertSame(1, $cache->setCalls);
    }
}
