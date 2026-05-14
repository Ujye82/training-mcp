<?php

namespace App\Mcp\Tools;

use App\Models\CocoaExport;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('cocoa-exports-get-by-year')]
#[Title('Get Cocoa Export By Year')]
#[Description('Fetches a single cocoa_exports row for a given year.')]
class GetCocoaExportByYearTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
        ]);

        $year = (int) $validated['year'];

        $row = CocoaExport::query()->where('year', $year)->first();

        if ($row === null) {
            return Response::error("No cocoa export record found for year {$year}.");
        }

        return Response::structured([
            'row' => $row->toArray(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year' => $schema->integer()
                ->description('The year to fetch.')
                ->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'row' => $schema->object()
                ->description('The cocoa_exports record as a JSON object.')
                ->required(),
        ];
    }
}

