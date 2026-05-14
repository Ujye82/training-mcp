<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\KokoSsoAnalystPrompt;
use App\Mcp\Resources\KokoSsoApiDocsResource;
use App\Mcp\Resources\KokoSsoSchemasResource;
use App\Mcp\Tools\KokoSsoFetchCnProdTool;
use App\Mcp\Tools\KokoSsoFetchGrindTool;
use App\Mcp\Tools\KokoSsoFetchLArea1Tool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Koko SSO (sso.koko.gov.my) Server')]
#[Version('0.1.0')]
#[Instructions('Tools, resources, and prompts for consuming public datasets from https://sso.koko.gov.my/api (L_grind, L_area1, CN_prod).')]
class KokoSsoServer extends Server
{
    protected array $supportedProtocolVersion = [
        '2026-01-26',
        '2025-11-25',
        '2025-06-18',
        '2025-03-26',
        '2024-11-05',
    ];

    protected array $tools = [
        KokoSsoFetchGrindTool::class,
        KokoSsoFetchLArea1Tool::class,
        KokoSsoFetchCnProdTool::class,
    ];

    protected array $resources = [
        KokoSsoApiDocsResource::class,
        KokoSsoSchemasResource::class,
    ];

    protected array $prompts = [
        KokoSsoAnalystPrompt::class,
    ];
}
