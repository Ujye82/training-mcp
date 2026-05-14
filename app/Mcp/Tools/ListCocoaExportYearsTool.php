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

#[Name('cocoa-exports-list-years')]
#[Title('List Cocoa Export Years')]
#[Description('Lists available years in the cocoa_exports dataset.')]
class ListCocoaExportYearsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:2100'],
        ]);

        $query = CocoaExport::query()->select('year');

        if (isset($validated['year_from'])) {
            $query->where('year', '>=', (int) $validated['year_from']);
        }

        if (isset($validated['year_to'])) {
            $query->where('year', '<=', (int) $validated['year_to']);
        }

        $years = $query->orderBy('year')->pluck('year')->map(fn ($y) => (int) $y)->all();

        return Response::structured([
            'count' => count($years),
            'years' => $years,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year_from' => $schema->integer()
                ->description('Optional inclusive starting year.')
                ->nullable(),
            'year_to' => $schema->integer()
                ->description('Optional inclusive ending year.')
                ->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'count' => $schema->integer()->required(),
            'years' => $schema->array()->items($schema->integer())->required(),
        ];
    }
}

