<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('current-weather')]
#[Title('Current Weather')]
#[Description('Fetches current weather for a location using Open-Meteo (no API key required).')]
class CurrentWeatherTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:100'],
            'units' => ['nullable', 'in:celsius,fahrenheit'],
        ], [
            'location.required' => 'You must specify a location to get the weather for. Example: "New York City" or "Tokyo".',
            'units.in' => 'Units must be either "celsius" or "fahrenheit".',
        ]);

        $location = $validated['location'];
        $units = $validated['units'] ?? 'celsius';

        $geo = Http::timeout(10)->get('https://geocoding-api.open-meteo.com/v1/search', [
            'name' => $location,
            'count' => 1,
            'language' => 'en',
            'format' => 'json',
        ]);

        if (! $geo->ok()) {
            return Response::error('Unable to look up that location right now. Try again with a nearby major city name.');
        }

        $geoJson = $geo->json();
        $first = $geoJson['results'][0] ?? null;

        if (! is_array($first) || ! isset($first['latitude'], $first['longitude'])) {
            return Response::error('Location not found. Try a more specific location like "Lagos, Nigeria" or "London, UK".');
        }

        $latitude = (float) $first['latitude'];
        $longitude = (float) $first['longitude'];
        $resolvedName = trim(implode(', ', array_filter([
            $first['name'] ?? null,
            $first['admin1'] ?? null,
            $first['country'] ?? null,
        ], fn ($v) => is_string($v) && $v !== '')));

        $temperatureUnit = $units === 'fahrenheit' ? 'fahrenheit' : 'celsius';

        $forecast = Http::timeout(10)->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
            'temperature_unit' => $temperatureUnit,
            'wind_speed_unit' => 'kmh',
            'timezone' => 'auto',
        ]);

        if (! $forecast->ok()) {
            return Response::error('Unable to fetch weather data right now. Please try again.');
        }

        $forecastJson = $forecast->json();
        $current = $forecastJson['current'] ?? null;

        if (! is_array($current)) {
            return Response::error('Weather data was returned in an unexpected format. Please try again.');
        }

        $temperature = $current['temperature_2m'] ?? null;
        $humidity = $current['relative_humidity_2m'] ?? null;
        $weatherCode = $current['weather_code'] ?? null;
        $windSpeed = $current['wind_speed_10m'] ?? null;
        $observedAt = $current['time'] ?? null;

        if (! is_numeric($temperature) || ! is_numeric($humidity) || ! is_numeric($windSpeed) || ! is_numeric($weatherCode)) {
            return Response::error('Weather data was incomplete. Please try again.');
        }

        return Response::structured([
            'resolved_location' => $resolvedName !== '' ? $resolvedName : $location,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'temperature' => (float) $temperature,
            'humidity' => (int) $humidity,
            'wind_speed_kmh' => (float) $windSpeed,
            'conditions' => $this->conditionsFromCode((int) $weatherCode),
            'units' => $units,
            'observed_at' => is_string($observedAt) ? $observedAt : null,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()
                ->description('The location to get the weather for (city, region, country). Example: "Accra, Ghana".')
                ->required(),
            'units' => $schema->string()
                ->enum(['celsius', 'fahrenheit'])
                ->description('The temperature units to use.')
                ->default('celsius'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'resolved_location' => $schema->string()->required(),
            'latitude' => $schema->number()->required(),
            'longitude' => $schema->number()->required(),
            'temperature' => $schema->number()->required(),
            'humidity' => $schema->integer()->required(),
            'wind_speed_kmh' => $schema->number()->required(),
            'conditions' => $schema->string()->required(),
            'units' => $schema->string()->enum(['celsius', 'fahrenheit'])->required(),
            'observed_at' => $schema->string()->nullable(),
        ];
    }

    private function conditionsFromCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            $code === 1 => 'Mainly clear',
            $code === 2 => 'Partly cloudy',
            $code === 3 => 'Overcast',
            $code === 45 => 'Fog',
            $code === 48 => 'Depositing rime fog',
            $code === 51 => 'Light drizzle',
            $code === 53 => 'Moderate drizzle',
            $code === 55 => 'Dense drizzle',
            $code === 56 => 'Light freezing drizzle',
            $code === 57 => 'Dense freezing drizzle',
            $code === 61 => 'Slight rain',
            $code === 63 => 'Moderate rain',
            $code === 65 => 'Heavy rain',
            $code === 66 => 'Light freezing rain',
            $code === 67 => 'Heavy freezing rain',
            $code === 71 => 'Slight snow fall',
            $code === 73 => 'Moderate snow fall',
            $code === 75 => 'Heavy snow fall',
            $code === 77 => 'Snow grains',
            $code === 80 => 'Slight rain showers',
            $code === 81 => 'Moderate rain showers',
            $code === 82 => 'Violent rain showers',
            $code === 85 => 'Slight snow showers',
            $code === 86 => 'Heavy snow showers',
            $code === 95 => 'Thunderstorm',
            $code === 96 => 'Thunderstorm with slight hail',
            $code === 99 => 'Thunderstorm with heavy hail',
            default => "Unknown (code {$code})",
        };
    }
}
