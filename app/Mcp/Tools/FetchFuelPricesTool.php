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

#[Name('fuelprice-fetch')]
#[Title('Fetch Fuel Prices (Malaysia)')]
#[Description('Fetches Malaysia weekly retail fuel prices (RON95, RON97, Diesel) from data.gov.my Data Catalogue API (id=fuelprice).')]
class FetchFuelPricesTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'series_type' => ['nullable', 'in:level,change_weekly'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'sort' => ['nullable', 'string', 'max:50'],
            'meta' => ['nullable', 'boolean'],
            'include' => ['nullable', 'string', 'max:200'],
            'exclude' => ['nullable', 'string', 'max:200'],
            'filter' => ['nullable', 'string', 'max:200'],
        ], [
            'date_start.date_format' => 'date_start must be in YYYY-MM-DD format.',
            'date_end.date_format' => 'date_end must be in YYYY-MM-DD format.',
            'series_type.in' => 'series_type must be either "level" or "change_weekly".',
        ]);

        $seriesType = $validated['series_type'] ?? 'level';
        $dateStart = $validated['date_start'] ?? null;
        $dateEnd = $validated['date_end'] ?? null;
        $limit = (int) ($validated['limit'] ?? 52);
        $sort = $validated['sort'] ?? 'date';
        $meta = (bool) ($validated['meta'] ?? false);
        $include = $validated['include'] ?? null;
        $exclude = $validated['exclude'] ?? null;
        $filter = $validated['filter'] ?? null;

        $seriesFilter = "{$seriesType}@series_type";
        $combinedFilter = $filter !== null && $filter !== '' ? "{$filter},{$seriesFilter}" : $seriesFilter;

        $query = array_filter([
            'id' => 'fuelprice',
            'limit' => $limit,
            'sort' => $sort,
            'meta' => $meta ? 'true' : null,
            'filter' => $combinedFilter,
            'date_start' => $dateStart !== null ? "{$dateStart}@date" : null,
            'date_end' => $dateEnd !== null ? "{$dateEnd}@date" : null,
            'include' => $include,
            'exclude' => $exclude,
        ], fn ($v) => $v !== null && $v !== '');

        $http = Http::timeout(15)->acceptJson();

        $token = env('DATA_GOV_MY_TOKEN');
        if (is_string($token) && $token !== '') {
            $http = $http->withHeaders([
                'Authorization' => "Token {$token}",
            ]);
        }

        $response = $http->get('https://api.data.gov.my/data-catalogue', $query);

        if (! $response->ok()) {
            $status = $response->status();
            $errors = $response->json('errors');

            if (is_array($errors) && count($errors) > 0) {
                $message = implode('; ', array_map(fn ($e) => is_scalar($e) ? (string) $e : json_encode($e), $errors));

                return Response::error("data.gov.my request failed (HTTP {$status}): {$message}");
            }

            return Response::error("data.gov.my request failed (HTTP {$status}).");
        }

        $json = $response->json();
        $data = null;
        $metaOut = null;

        if (is_array($json) && array_key_exists('data', $json) && array_key_exists('meta', $json)) {
            $data = $json['data'];
            $metaOut = $json['meta'];
        } else {
            $data = $json;
        }

        if (! is_array($data)) {
            return Response::error('data.gov.my returned an unexpected response format.');
        }

        return Response::structured([
            'source' => [
                'endpoint' => 'https://api.data.gov.my/data-catalogue',
                'id' => 'fuelprice',
            ],
            'query' => $query,
            'meta' => is_array($metaOut) ? $metaOut : null,
            'data' => $data,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'series_type' => $schema->string()
                ->enum(['level', 'change_weekly'])
                ->description('Which series to retrieve. "level" is price in RM/L, "change_weekly" is weekly change in RM.')
                ->default('level'),
            'date_start' => $schema->string()
                ->description('Inclusive start date in YYYY-MM-DD (applied to the "date" column).')
                ->nullable(),
            'date_end' => $schema->string()
                ->description('Inclusive end date in YYYY-MM-DD (applied to the "date" column).')
                ->nullable(),
            'limit' => $schema->integer()
                ->description('Maximum number of records to return (1-500).')
                ->default(52),
            'sort' => $schema->string()
                ->description('Sort order. Example: "date" (ascending) or "-date" (descending).')
                ->default('date'),
            'meta' => $schema->boolean()
                ->description('When true, asks the API to include response metadata.')
                ->default(false),
            'include' => $schema->string()
                ->description('Comma-separated columns to include in response records.')
                ->nullable(),
            'exclude' => $schema->string()
                ->description('Comma-separated columns to exclude from response records.')
                ->nullable(),
            'filter' => $schema->string()
                ->description('Additional exact-match filters using request-query syntax, e.g. "2024-06-13@date". This is combined with the series_type filter.')
                ->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->object()
                ->description('Source dataset identifier and endpoint.')
                ->required(),
            'query' => $schema->object()
                ->description('The query parameters sent to the API.')
                ->required(),
            'meta' => $schema->object()
                ->description('Response metadata when meta=true.')
                ->nullable(),
            'data' => $schema->array()
                ->items($schema->object())
                ->description('List of records returned by the API.')
                ->required(),
        ];
    }
}
