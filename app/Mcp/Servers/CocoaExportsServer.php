<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\CocoaExportAnalystPrompt;
use App\Mcp\Resources\CocoaExportSchemaResource;
use App\Mcp\Resources\CocoaExportSampleCsvResource;
use App\Mcp\Resources\CocoaExportYearResource;
use App\Mcp\Tools\CompareCocoaExportsTool;
use App\Mcp\Tools\CocoaExportSummaryTool;
use App\Mcp\Tools\GetCocoaExportByYearTool;
use App\Mcp\Tools\ListCocoaExportYearsTool;
use App\Mcp\Tools\QueryCocoaExportsTool;
use App\Mcp\Tools\RefreshCocoaExportsFromSampleCsvTool;
use App\Mcp\Tools\UpsertCocoaExportTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Cocoa Exports Server')]
#[Version('0.1.0')]
#[Instructions('Tools, resources, and prompts for exploring and maintaining the cocoa_exports dataset in this Laravel app.')]
class CocoaExportsServer extends Server
{
    protected array $supportedProtocolVersion = [
        '2026-01-26',
        '2025-11-25',
        '2025-06-18',
        '2025-03-26',
        '2024-11-05',
    ];

    protected array $tools = [
        ListCocoaExportYearsTool::class,
        GetCocoaExportByYearTool::class,
        QueryCocoaExportsTool::class,
        CocoaExportSummaryTool::class,
        CompareCocoaExportsTool::class,
        UpsertCocoaExportTool::class,
        RefreshCocoaExportsFromSampleCsvTool::class,
    ];

    protected array $resources = [
        CocoaExportSchemaResource::class,
        CocoaExportSampleCsvResource::class,
        CocoaExportYearResource::class,
    ];

    protected array $prompts = [
        CocoaExportAnalystPrompt::class,
    ];
}

