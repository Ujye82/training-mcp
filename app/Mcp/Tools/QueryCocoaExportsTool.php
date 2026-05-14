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

#[Name('cocoa-exports-query')]
#[Title('Query Cocoa Exports')]
#[Description('Queries cocoa_exports with optional year range and sorting.')]
class QueryCocoaExportsTool extends Tool
{
    private const SORTABLE_FIELDS = [
        'year',
        'total_value_rm_thousand',
        'cocoa_beans_quantity_ton',
        'cocoa_beans_value_rm_thousand',
        'cocoa_beans_fob_rm_per_ton',
        'cocoa_butter_value_rm_thousand',
        'cocoa_powder_value_rm_thousand',
        'chocolate_value_rm_thousand',
    ];

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
            'sort_by' => ['nullable', 'string', 'in:'.implode(',', self::SORTABLE_FIELDS)],
            'sort_dir' => ['nullable', 'string', 'in:asc,desc'],
        ], [
            'sort_by.in' => 'sort_by must be one of: '.implode(', ', self::SORTABLE_FIELDS),
        ]);

        $query = CocoaExport::query();

        if (isset($validated['year_from'])) {
            $query->where('year', '>=', (int) $validated['year_from']);
        }

        if (isset($validated['year_to'])) {
            $query->where('year', '<=', (int) $validated['year_to']);
        }

        $sortBy = $validated['sort_by'] ?? 'year';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $query->orderBy($sortBy, $sortDir);

        $limit = (int) ($validated['limit'] ?? 50);

        $rows = $query->limit($limit)->get()->map(fn (CocoaExport $row) => $row->toArray())->all();

        return Response::structured([
            'count' => count($rows),
            'rows' => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year_from' => $schema->integer()->description('Optional inclusive starting year.')->nullable(),
            'year_to' => $schema->integer()->description('Optional inclusive ending year.')->nullable(),
            'limit' => $schema->integer()->description('Max number of rows to return (1-200).')->default(50),
            'sort_by' => $schema->string()->enum(self::SORTABLE_FIELDS)->description('Field to sort by.')->default('year'),
            'sort_dir' => $schema->string()->enum(['asc', 'desc'])->description('Sort direction.')->default('asc'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'count' => $schema->integer()->required(),
            'rows' => $schema->array()->items($schema->object())->required(),
        ];
    }
}

