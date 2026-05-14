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

#[Name('cocoa-exports-compare')]
#[Title('Compare Cocoa Exports')]
#[Description('Compares a metric between two years and returns absolute and percentage change.')]
class CompareCocoaExportsTool extends Tool
{
    private const METRICS = [
        'total_value_rm_thousand',
        'cocoa_beans_quantity_ton',
        'cocoa_beans_value_rm_thousand',
        'cocoa_beans_fob_rm_per_ton',
        'cocoa_butter_quantity_ton',
        'cocoa_butter_value_rm_thousand',
        'cocoa_butter_fob_rm_per_ton',
        'cocoa_powder_quantity_ton',
        'cocoa_powder_value_rm_thousand',
        'cocoa_powder_fob_rm_per_ton',
        'chocolate_quantity_ton',
        'chocolate_value_rm_thousand',
        'chocolate_fob_rm_per_ton',
    ];

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year_a' => ['required', 'integer', 'min:1900', 'max:2100'],
            'year_b' => ['required', 'integer', 'min:1900', 'max:2100'],
            'metric' => ['required', 'string', 'in:'.implode(',', self::METRICS)],
        ], [
            'metric.in' => 'metric must be one of: '.implode(', ', self::METRICS),
        ]);

        $yearA = (int) $validated['year_a'];
        $yearB = (int) $validated['year_b'];
        $metric = $validated['metric'];

        $a = CocoaExport::query()->where('year', $yearA)->first();
        $b = CocoaExport::query()->where('year', $yearB)->first();

        if ($a === null) {
            return Response::error("No record found for year_a ({$yearA}).");
        }

        if ($b === null) {
            return Response::error("No record found for year_b ({$yearB}).");
        }

        $valueA = is_numeric($a->{$metric}) ? (float) $a->{$metric} : null;
        $valueB = is_numeric($b->{$metric}) ? (float) $b->{$metric} : null;

        if ($valueA === null || $valueB === null) {
            return Response::structured([
                'metric' => $metric,
                'year_a' => $yearA,
                'year_b' => $yearB,
                'value_a' => $valueA,
                'value_b' => $valueB,
                'diff' => null,
                'pct_change' => null,
                'note' => 'One or both values are missing for the selected metric.',
            ]);
        }

        $diff = $valueB - $valueA;
        $pctChange = $valueA != 0.0 ? ($diff / $valueA) : null;

        return Response::structured([
            'metric' => $metric,
            'year_a' => $yearA,
            'year_b' => $yearB,
            'value_a' => $valueA,
            'value_b' => $valueB,
            'diff' => $diff,
            'pct_change' => $pctChange,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year_a' => $schema->integer()->description('First year.')->required(),
            'year_b' => $schema->integer()->description('Second year.')->required(),
            'metric' => $schema->string()->enum(self::METRICS)->description('Metric column to compare.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'metric' => $schema->string()->required(),
            'year_a' => $schema->integer()->required(),
            'year_b' => $schema->integer()->required(),
            'value_a' => $schema->number()->nullable(),
            'value_b' => $schema->number()->nullable(),
            'diff' => $schema->number()->nullable(),
            'pct_change' => $schema->number()->nullable(),
            'note' => $schema->string()->nullable(),
        ];
    }
}

