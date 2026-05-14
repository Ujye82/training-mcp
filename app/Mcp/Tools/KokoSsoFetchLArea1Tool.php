<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('koko-sso-l-area1-fetch')]
#[Title('Fetch L_area1 (sso.koko.gov.my)')]
#[Description('Fetches the L_area1 dataset from https://sso.koko.gov.my/api/L_area1 and optionally filters by year range and month.')]
class KokoSsoFetchLArea1Tool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year_start' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_end' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'sort' => ['nullable', 'in:year,-year'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $yearStart = $validated['year_start'] ?? null;
        $yearEnd = $validated['year_end'] ?? null;
        $month = $validated['month'] ?? null;
        $sort = $validated['sort'] ?? 'year';
        $limit = (int) ($validated['limit'] ?? 5000);

        if ($yearStart !== null && $yearEnd !== null && $yearStart > $yearEnd) {
            return Response::error('year_start must be less than or equal to year_end.');
        }

        $endpoint = 'https://sso.koko.gov.my/api/L_area1';

        $verifyEnv = env('SSO_KOKO_SSL_VERIFY', true);
        $verifyBool = filter_var($verifyEnv, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $verify = $verifyBool ?? true;

        $caBundle = env('SSO_KOKO_CA_BUNDLE');
        if ($verify === true && is_string($caBundle) && $caBundle !== '') {
            $verify = $caBundle;
        }

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->withOptions(['verify' => $verify])
                ->get($endpoint);
        } catch (ConnectionException $e) {
            $message = $e->getMessage();

            if (str_contains($message, 'cURL error 60')) {
                return Response::error('SSL verification failed (cURL error 60). Set SSO_KOKO_CA_BUNDLE to a CA bundle path (cacert.pem) or set SSO_KOKO_SSL_VERIFY=false for local dev.');
            }

            return Response::error('Network error while calling sso.koko.gov.my.');
        }

        if (! $response->ok()) {
            return Response::error("sso.koko.gov.my request failed (HTTP {$response->status()}).");
        }

        $data = $response->json();
        if (! is_array($data)) {
            return Response::error('sso.koko.gov.my returned an unexpected response format.');
        }

        $filtered = array_values(array_filter($data, function ($row) use ($yearStart, $yearEnd, $month) {
            if (! is_array($row)) {
                return false;
            }

            $yearRaw = $row['year'] ?? null;
            $year = is_scalar($yearRaw) ? (int) trim((string) $yearRaw) : null;

            if ($year === null || $year === 0) {
                return false;
            }

            if ($yearStart !== null && $year < $yearStart) {
                return false;
            }

            if ($yearEnd !== null && $year > $yearEnd) {
                return false;
            }

            if ($month !== null) {
                $monthRaw = $row['month'] ?? null;
                $monthParsed = null;

                if (is_scalar($monthRaw)) {
                    $trimmed = trim((string) $monthRaw);
                    $monthParsed = $trimmed !== '' && ctype_digit($trimmed) ? (int) $trimmed : null;
                }

                if ($monthParsed !== $month) {
                    return false;
                }
            }

            return true;
        }));

        usort($filtered, function (array $a, array $b) use ($sort) {
            $ay = (int) trim((string) ($a['year'] ?? '0'));
            $by = (int) trim((string) ($b['year'] ?? '0'));

            $am = null;
            $bm = null;

            $amRaw = $a['month'] ?? null;
            $bmRaw = $b['month'] ?? null;

            if (is_scalar($amRaw)) {
                $t = trim((string) $amRaw);
                $am = $t !== '' && ctype_digit($t) ? (int) $t : null;
            }

            if (is_scalar($bmRaw)) {
                $t = trim((string) $bmRaw);
                $bm = $t !== '' && ctype_digit($t) ? (int) $t : null;
            }

            if ($ay === $by) {
                $amCmp = ($am ?? 99) <=> ($bm ?? 99);

                return $sort === '-year' ? -$amCmp : $amCmp;
            }

            return $sort === '-year' ? $by <=> $ay : $ay <=> $by;
        });

        if (count($filtered) > $limit) {
            $filtered = array_slice($filtered, 0, $limit);
        }

        return Response::structured([
            'source' => [
                'endpoint' => $endpoint,
                'dataset' => 'L_area1',
            ],
            'filters' => [
                'year_start' => $yearStart,
                'year_end' => $yearEnd,
                'month' => $month,
                'sort' => $sort,
                'limit' => $limit,
            ],
            'count' => count($filtered),
            'data' => $filtered,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year_start' => $schema->integer()
                ->description('Optional inclusive starting year (e.g., 2010).')
                ->nullable(),
            'year_end' => $schema->integer()
                ->description('Optional inclusive ending year (e.g., 2025).')
                ->nullable(),
            'month' => $schema->integer()
                ->description('Optional month filter (1-12). Only matches rows where month is set to a numeric value.')
                ->nullable(),
            'sort' => $schema->string()
                ->enum(['year', '-year'])
                ->description('Sort order by year (month is used as a secondary sort when present).')
                ->default('year'),
            'limit' => $schema->integer()
                ->description('Maximum number of records to return (1-5000).')
                ->default(5000),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->object()->required(),
            'filters' => $schema->object()->required(),
            'count' => $schema->integer()->required(),
            'data' => $schema->array()->items($schema->object())->required(),
        ];
    }
}
