<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\FuelPriceAnalystPrompt;
use App\Mcp\Resources\FuelPriceApiDocsResource;
use App\Mcp\Resources\FuelPriceSchemaResource;
use App\Mcp\Tools\FetchFuelPricesTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Fuel Price Server')]
#[Version('0.1.0')]
#[Instructions('Tools, resources, and prompts for Malaysia weekly retail fuel prices (RON95/RON97/Diesel) sourced from data.gov.my.')]
class FuelPriceServer extends Server
{
    protected array $supportedProtocolVersion = [
        '2026-01-26',
        '2025-11-25',
        '2025-06-18',
        '2025-03-26',
        '2024-11-05',
    ];

    protected array $tools = [
        FetchFuelPricesTool::class,
    ];

    protected array $resources = [
        FuelPriceSchemaResource::class,
        FuelPriceApiDocsResource::class,
    ];

    protected array $prompts = [
        FuelPriceAnalystPrompt::class,
    ];
}

