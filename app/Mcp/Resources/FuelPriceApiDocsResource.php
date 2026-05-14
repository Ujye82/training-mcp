<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('fuelprice-api-docs')]
#[Title('data.gov.my Data Catalogue API Docs (Fuel Price)')]
#[Description('Quick reference for querying the fuelprice dataset via the data.gov.my Data Catalogue API.')]
#[Uri('file://resources/fuelprice/api-docs.json')]
#[MimeType('application/json')]
class FuelPriceApiDocsResource extends Resource
{
    public function handle(): Response
    {
        return Response::json([
            'endpoint' => 'GET https://api.data.gov.my/data-catalogue',
            'required' => [
                'id' => 'fuelprice',
            ],
            'query_parameters' => [
                'filter' => 'Exact match filters: ?filter=<value>@<column> (comma-separate for multiple). Example: ?filter=level@series_type',
                'date_start' => 'Inclusive start date filter: ?date_start=<YYYY-MM-DD>@<date_column>. Example: ?date_start=2024-01-01@date',
                'date_end' => 'Inclusive end date filter: ?date_end=<YYYY-MM-DD>@<date_column>. Example: ?date_end=2024-12-31@date',
                'sort' => 'Sort columns: ?sort=date or ?sort=-date',
                'limit' => 'Max records to return: ?limit=52',
                'include' => 'Column projection: ?include=date,ron95,ron97,diesel',
                'exclude' => 'Column projection: ?exclude=ron95_skps,ron95_budi95',
                'meta' => 'When true, response wraps as {meta, data}: ?meta=true',
            ],
            'reference' => [
                'data_catalogue_api_docs' => 'https://developer.data.gov.my/static-api/data-catalogue',
                'request_query_docs' => 'https://developer.data.gov.my/request-query',
                'response_format_docs' => 'https://developer.data.gov.my/response-format',
                'dataset_page' => 'https://data.gov.my/data-catalogue/fuelprice',
            ],
            'examples' => [
                'latest_prices' => 'https://api.data.gov.my/data-catalogue?id=fuelprice&filter=level@series_type&sort=-date&limit=1',
                'prices_2024' => 'https://api.data.gov.my/data-catalogue?id=fuelprice&filter=level@series_type&date_start=2024-01-01@date&date_end=2024-12-31@date&sort=date',
                'weekly_change_last_12' => 'https://api.data.gov.my/data-catalogue?id=fuelprice&filter=change_weekly@series_type&sort=-date&limit=12',
            ],
        ]);
    }
}

