<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('koko-sso-api-docs')]
#[Title('sso.koko.gov.my API Docs (Selected Endpoints)')]
#[Description('Quick reference for consuming JSON datasets from https://sso.koko.gov.my/api (L_grind, L_area1, CN_prod).')]
#[Uri('file://resources/koko-sso/api-docs.json')]
#[MimeType('application/json')]
class KokoSsoApiDocsResource extends Resource
{
    public function handle(): Response
    {
        return Response::json([
            'base_url' => 'https://sso.koko.gov.my/api',
            'authentication' => [
                'required' => false,
                'notes' => 'These endpoints currently respond to unauthenticated GET requests.',
            ],
            'endpoints' => [
                [
                    'name' => 'L_grind',
                    'method' => 'GET',
                    'url' => 'https://sso.koko.gov.my/api/L_grind',
                    'returns' => 'JSON array of records (one per year).',
                    'example_record' => [
                        'year' => '2023',
                        'ntotground' => '370207.0',
                        'infostat' => '',
                        'NoteBI' => 'e',
                        'NoteBM' => 'a',
                    ],
                ],
                [
                    'name' => 'L_area1',
                    'method' => 'GET',
                    'url' => 'https://sso.koko.gov.my/api/L_area1',
                    'returns' => 'JSON array of records (mostly by year; some rows may include month).',
                    'notes' => [
                        'month may be null, blank, or a numeric string; do not assume it is always present.',
                        'dt_updated is returned as a timestamp string.',
                    ],
                    'example_record' => [
                        'year' => '2021',
                        'month' => '',
                        'est_no12' => '2.0',
                        'est_ha12' => '164.44',
                        'smh_no12' => '3057.0',
                        'smh_ha12' => '3280.04',
                        'dt_updated' => '2021-03-04 00:00:00.000',
                    ],
                ],
                [
                    'name' => 'CN_prod',
                    'method' => 'GET',
                    'url' => 'https://sso.koko.gov.my/api/CN_prod',
                    'returns' => 'JSON array of records (one per year).',
                    'notes' => [
                        'year sometimes contains trailing spaces; consumers should trim before casting to int.',
                        'Some years may appear more than once.',
                    ],
                    'example_record' => [
                        'year' => '2025',
                        'peninsular' => '72.57',
                        'sabah' => '179.62',
                        'sarawak' => '29.10',
                        'malaysia' => '281.29',
                        'infostat' => '',
                        'NoteBI' => 'e',
                        'NoteBM' => 'a',
                    ],
                ],
            ],
            'examples' => [
                'L_grind_all' => 'https://sso.koko.gov.my/api/L_grind',
                'L_area1_all' => 'https://sso.koko.gov.my/api/L_area1',
                'CN_prod_all' => 'https://sso.koko.gov.my/api/CN_prod',
            ],
            'consumer_notes' => [
                'All three endpoints return a JSON array, not an object wrapper.',
                'Numeric values are returned as strings; convert as needed.',
                'When analyzing by year, trim year strings before casting.',
            ],
        ]);
    }
}
