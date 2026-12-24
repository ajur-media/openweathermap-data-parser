<?php

namespace Tests\Unit;

use AJUR\OpenWeatherMap\CurrentWeather;
use AJUR\OpenWeatherMap\CurrentWeatherGroup;
use AJUR\OpenWeatherMap\Exception as OWMException;
use AJUR\OpenWeatherMap\History;
use AJUR\OpenWeatherMap\Util\City;
use AJUR\OpenWeatherMap\Util\Sun;
use AJUR\OpenWeatherMap\Util\Temperature;
use AJUR\OpenWeatherMap\Util\Time;
use AJUR\OpenWeatherMap\Util\Unit;
use AJUR\OpenWeatherMap\Util\Weather;
use AJUR\OpenWeatherMap\Util\Wind;
use AJUR\OpenWeatherMap\UVIndex;
use AJUR\OpenWeatherMap\WeatherHistory;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixture;

final class UtilTest extends TestCase
{
    public function testTimeWithFromOnlyKeepsTimeAndUsesEndOfDay(): void
    {
        $time = new Time('2024-12-24T15:30:00Z');

        $this->assertSame('2024-12-24T15:30:00+00:00', $time->from->format('c'));
        $this->assertSame('2024-12-24T00:00:00+00:00', $time->day->format('c'));
        $this->assertSame('2024-12-24T23:59:59+00:00', $time->to->format('c'));
    }

    public function testTimeWithFromAndToPreservesBoth(): void
    {
        $time = new Time('2024-12-24T15:30:00Z', '2024-12-24T18:45:00Z');

        $this->assertSame('2024-12-24T15:30:00+00:00', $time->from->format('c'));
        $this->assertSame('2024-12-24T18:45:00+00:00', $time->to->format('c'));
    }

    public function testTimeAcceptsDateTimeImmutableAndPreservesTimezone(): void
    {
        $from = new \DateTimeImmutable('2024-12-24T15:30:00+03:00');
        $time = new Time($from);

        $this->assertSame('2024-12-24T15:30:00+03:00', $time->from->format('c'));
        $this->assertSame('2024-12-24T23:59:59+03:00', $time->to->format('c'));
        $this->assertInstanceOf(\DateTime::class, $time->from);
    }

    public function testSunRejectsSunsetBeforeSunrise(): void
    {
        $this->expectException(\LogicException::class);
        new Sun(new \DateTime('2024-12-24T15:00:00Z'), new \DateTime('2024-12-24T08:00:00Z'));
    }

    public function testUnitFormattingAndDescription(): void
    {
        $unit = new Unit(12.5, 'celsius', 'temperature');

        $this->assertSame('&deg;C', $unit->getUnit());
        $this->assertSame('12.5 &deg;C', (string)$unit);
        $this->assertSame('temperature', $unit->getDescription());
    }

    public function testUnitConvertsFahrenheitAndEmptyUnit(): void
    {
        $this->assertSame('F', (new Unit(10, 'fahrenheit'))->getUnit());
        $this->assertSame('0', (string)new Unit(0.0));
    }

    public function testWeatherUtilities(): void
    {
        $weather = new Weather(800, 'clear sky', '01d');
        $this->assertSame('clear sky', (string)$weather);
        $this->assertSame('//openweathermap.org/img/w/01d.png', $weather->getIconUrl());

        $city = new City('536203', 'SPb', '59.9', '30.3', 'RU', '5000000');
        $this->assertSame(536203, $city->id);
        $this->assertSame('SPb', $city->name);
        $this->assertSame(59.9, $city->lat);
        $this->assertSame(5000000, $city->population);
    }

    public function testNullableWindDirectionAndTemperatureFields(): void
    {
        $unit = new Unit(10);
        $wind = new Wind($unit);
        $this->assertNull($wind->direction);

        $temperature = new Temperature($unit, $unit, $unit);
        $this->assertNull($temperature->day);
        $this->assertNull($temperature->morning);
        $this->assertNull($temperature->evening);
        $this->assertNull($temperature->night);
    }

    public function testCurrentWeatherJsonWithAllFields(): void
    {
        $weather = new CurrentWeather(json_decode(Fixture::get('current_weather.json')), 'metric');

        $this->assertEqualsWithDelta(1.5, $weather->temperature->getValue(), 0.001);
        $this->assertSame('&deg;C', $weather->temperature->getUnit());
        $this->assertEqualsWithDelta(0.5, $weather->precipitation->getValue(), 0.001);
        $this->assertSame('1h', $weather->precipitation->getUnit());
        $this->assertEqualsWithDelta(120.0, $weather->wind->direction->getValue(), 0.001);
        $this->assertSame('RU', $weather->city->country);
        $this->assertSame(536203, $weather->city->id);
    }

    public function testCurrentWeatherJsonWithoutOptionalFields(): void
    {
        $data = json_decode(Fixture::get('current_weather.json'));
        unset($data->rain, $data->wind->deg, $data->sys->country);

        $weather = new CurrentWeather($data, 'metric');

        $this->assertSame('0', $weather->precipitation->getFormatted());
        $this->assertNull($weather->wind->direction);
        $this->assertNull($weather->city->country);
    }

    public function testCurrentWeatherJsonMalformedPayloadThrowsOWMException(): void
    {
        $data = json_decode(Fixture::get('current_weather.json'));
        unset($data->main->temp);

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('Malformed OpenWeatherMap current weather JSON response');
        new CurrentWeather($data, 'metric');
    }

    public function testCurrentWeatherJsonInvalidTimestampThrowsOWMException(): void
    {
        $data = json_decode(Fixture::get('current_weather.json'));
        $data->dt = 'invalid';

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('invalid dt');
        new CurrentWeather($data, 'metric');
    }

    public function testCurrentWeatherXml(): void
    {
        $weather = new CurrentWeather(new \SimpleXMLElement(Fixture::get('current_weather.xml')), 'metric');

        $this->assertEqualsWithDelta(1.5, $weather->temperature->getValue(), 0.001);
        $this->assertSame('Sankt-Peterburg', $weather->city->name);
        $this->assertSame('clear sky', (string)$weather->weather);
        $this->assertSame('2024-12-24T12:00:00+00:00', $weather->lastUpdate->format('c'));
    }

    public function testCurrentWeatherRejectsInvalidDataObject(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CurrentWeather('invalid', 'metric');
    }

    public function testHistoryWithoutRainHasZeroPrecipitation(): void
    {
        $history = new History(
            new City(1),
            ['id' => 800, 'description' => 'clear', 'icon' => '01d'],
            ['now' => 274.65, 'min' => 273.15, 'max' => 275.15],
            1012,
            80,
            10,
            null,
            ['speed' => 2.5],
            new \DateTime('@1735000000')
        );

        $this->assertSame('0', $history->precipitation->getFormatted());
        $this->assertNull($history->wind->direction);
    }

    public function testHistoryWithRain(): void
    {
        $history = new History(
            new City(1),
            ['id' => 800, 'description' => 'clear', 'icon' => '01d'],
            ['now' => 274.65, 'min' => 273.15, 'max' => 275.15],
            1012,
            80,
            10,
            ['val' => 0.5, 'unit' => '3h'],
            ['speed' => 2.5, 'deg' => 90],
            new \DateTime('@1735000000')
        );

        $this->assertSame('0.5 3h', $history->precipitation->getFormatted());
        $this->assertEqualsWithDelta(90.0, $history->wind->direction->getValue(), 0.001);
    }

    public function testWeatherHistoryWithCoordinatesQueryAndNoRain(): void
    {
        $data = json_decode(Fixture::get('weather_history.json'), true);
        unset($data['list'][0]['rain'], $data['list'][1]['rain']);

        $history = new WeatherHistory($data, ['lat' => 59.9, 'lon' => 30.3]);
        $items = iterator_to_array($history);

        $this->assertEqualsWithDelta(59.9, $history->city->lat, 0.001);
        $this->assertEqualsWithDelta(30.3, $history->city->lon, 0.001);
        $this->assertNull($history->city->name);
        $this->assertCount(2, $items);
        $this->assertSame('0', $items[0]->precipitation->getFormatted());
    }

    public function testWeatherHistoryRejectsInvalidDt(): void
    {
        $data = json_decode(Fixture::get('weather_history.json'), true);
        $data['list'][0]['dt'] = 'invalid';

        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('invalid dt');
        new WeatherHistory($data, 'Berlin');
    }

    public function testCurrentWeatherGroupRejectsMissingList(): void
    {
        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('missing list');
        new CurrentWeatherGroup(json_decode('{"foo":"bar"}'), 'metric');
    }

    public function testUVIndexMalformedPayloadThrowsOWMException(): void
    {
        $this->expectException(OWMException::class);
        $this->expectExceptionMessage('Malformed OpenWeatherMap UV index response');
        new UVIndex(json_decode('{"time":"2024-12-24T12:00:00Z"}'));
    }
}
