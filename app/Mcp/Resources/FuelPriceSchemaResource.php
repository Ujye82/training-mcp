<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('fuelprice-schema')]
#[Title('Fuel Price Schema (Malaysia)')]
#[Description('Describes the fuelprice dataset fields, units, and caveats.')]
#[Uri('file://resources/fuelprice/schema.json')]
#[MimeType('application/json')]
class FuelPriceSchemaResource extends Resource
{
    public function handle(): Response
    {
        return Response::json([
            'dataset' => 'fuelprice',
            'title' => 'Price of Petroleum & Diesel (Malaysia)',
            'units' => [
                'level' => [
                    'ron95' => 'RM per litre',
                    'ron97' => 'RM per litre',
                    'diesel' => 'RM per litre (Peninsular Malaysia)',
                    'diesel_eastmsia' => 'RM per litre (East Malaysia)',
                    'ron95_budi95' => 'RM per litre (BUDI 95)',
                    'ron95_skps' => 'RM per litre (SKPS)',
                ],
                'change_weekly' => [
                    'ron95' => 'RM per litre (weekly change)',
                    'ron97' => 'RM per litre (weekly change)',
                    'diesel' => 'RM per litre (weekly change)',
                    'diesel_eastmsia' => 'RM per litre (weekly change)',
                    'ron95_budi95' => 'RM per litre (weekly change)',
                    'ron95_skps' => 'RM per litre (weekly change)',
                ],
            ],
            'fields' => [
                'series_type' => 'string (level|change_weekly)',
                'date' => 'date (YYYY-MM-DD)',
                'ron95' => 'number|null',
                'ron97' => 'number|null',
                'diesel' => 'number|null',
                'diesel_eastmsia' => 'number|null',
                'ron95_budi95' => 'number|null',
                'ron95_skps' => 'number|null',
            ],
            'caveats' => [
                'Diesel subsidies were removed in Peninsular Malaysia on 2024-06-10, creating a discontinuous jump in diesel prices.',
                'From 2024-06-13 onward, diesel is announced separately for Peninsular Malaysia and East Malaysia (Sarawak, Sabah, W.P. Labuan).',
                'From 2025-09-30, RON95 may appear as general market price plus subsidised variants (BUDI 95, SKPS).',
            ],
            'reference' => [
                'dataset_page' => 'https://data.gov.my/data-catalogue/fuelprice',
                'api_endpoint' => 'https://api.data.gov.my/data-catalogue?id=fuelprice',
            ],
        ]);
    }
}

