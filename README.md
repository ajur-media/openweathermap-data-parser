OpenWeatherMap PHP API
======================

A PHP library to retrieve and parse weather data from [OpenWeatherMap.org](https://openweathermap.org).
It normalizes and abstracts OpenWeatherMap responses and provides typed value objects for current weather,
forecasts, history, weather groups and UV index data.

This library is neither maintained by OpenWeatherMap nor is it their official PHP API.

Requirements
============

- PHP 8.2 or higher
- Extensions: `curl`, `json`, `libxml`, `simplexml`, `xml`
- Composer

Main dependencies:

- `psr/log` for optional PSR-3 logging
- `mj4444/simple-http-client` for HTTP transport in the default `CurlFetcher`

Installation
============

```shell
composer require ajur-media/openweathermap-data-parser
```

Example
=======

```php
<?php

use AJUR\OpenWeatherMap;
use AJUR\OpenWeatherMap\Exception as OWMException;

require 'vendor/autoload.php';

// The API key is required and must not be empty.
$owm = new OpenWeatherMap('YOUR-API-KEY');

try {
    // Query: city name, city id, coordinates array ['lat' => ..., 'lon' => ...], or 'zip:12345,CC'
    $weather = $owm->getWeather('Berlin', 'metric', 'en');

    echo $weather->temperature;               // e.g. "1.5 &deg;C"
    echo $weather->humidity->getFormatted();  // e.g. "80 %"
    echo $weather->weather->getIconUrl();
} catch (OWMException $e) {
    echo 'OpenWeatherMap error: ' . $e->getMessage() . ' (code ' . $e->getCode() . ')' . PHP_EOL;
} catch (\Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
```

Forecast example
================

```php
$forecast = $owm->getWeatherForecast('Berlin', 'metric', 'ru', '', 3);

foreach ($forecast as $item) {
    echo $item->time->from->format('Y-m-d H:i') . ': ' . $item->temperature . PHP_EOL;
}
```

More API methods:

- `getWeatherGroup(array $ids, ...)` — current weather for several city ids
- `getDailyWeatherForecast(...)` — daily forecast
- `getWeatherHistory(...)` — historical weather
- `getCurrentUVIndex(float $lat, float $lon)` — current UV index
- `getUVIndex(float $lat, float $lon, \DateTimeInterface $dateTime, string $timePrecision = 'day')` — UV index for a date/time
- `getRaw*` methods — raw API responses

Configuration
=============

Logging
-------

```php
use Psr\Log\LoggerInterface;

$owm = new OpenWeatherMap('YOUR-API-KEY', null, false, 600, $logger);
// or later:
$owm->setLogger($logger);
```

Custom fetcher
--------------

You can pass any implementation of `AJUR\OpenWeatherMap\Fetcher\FetcherInterface`:

```php
use AJUR\OpenWeatherMap\Fetcher\FetcherInterface;

final class MyFetcher implements FetcherInterface
{
    public function fetch($url)
    {
        // Return the response body as a string or throw an exception.
    }
}

$owm = new OpenWeatherMap('YOUR-API-KEY', new MyFetcher());
```

The default `CurlFetcher` uses `mj4444/simple-http-client`, supports connect/request timeouts
(5 s / 10 s by default, configurable through cURL options) and converts transport errors into
`AJUR\OpenWeatherMap\Exception`. `FileGetContentsFetcher` is available as a fallback.

Caching
-------

Extend `AJUR\OpenWeatherMap\AbstractCache` and pass an instance to the constructor:

```php
$owm = new OpenWeatherMap('YOUR-API-KEY', null, new MyCache(), 600);
```

Passing `0` as the cache lifetime disables caching. `$owm->wasCached()` reports whether the last
response came from the cache.

Error handling
==============

- Empty or whitespace-only API keys throw `InvalidArgumentException`.
- Invalid constructor arguments throw `InvalidArgumentException`.
- OpenWeatherMap API errors, malformed JSON/XML and transport failures throw
  `AJUR\OpenWeatherMap\Exception`. The API error code from the response is preserved in `getCode()`.

Notes on behavior
=================

- `AJUR\OpenWeatherMap\Util\Time` with only `$from` keeps the original start time and sets
  `$to` to `23:59:59` of the same day.
- UV index methods accept both `DateTime` and `DateTimeImmutable`; the input object is not mutated.
- Parsing is defensive: missing optional fields (`rain`, wind `deg`, etc.) do not produce warnings.

Testing
=======

```shell
composer install
./vendor/bin/phpunit --configuration phpunit.xml.dist
```

The test suite runs without network access and uses fixtures. CI runs on PHP 8.2, 8.3 and 8.4.

License
=======

MIT — see the [LICENSE](LICENSE) file distributed with this source code.

Please read the official OpenWeatherMap links before using the service:

- [OpenWeatherMap.org/terms](https://openweathermap.org/terms)
- [OpenWeatherMap.org/appid](https://openweathermap.org/appid)
- [OpenWeatherMap.org/price](https://openweathermap.org/price)
