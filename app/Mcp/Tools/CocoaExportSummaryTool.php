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

#[Name('cocoa-exports-summary')]
#[Title('Cocoa Exports Summary')]
#[Description('Computes summary statistics across a year range (totals, best year, and growth for a metric).')]
class CocoaExportSummaryTool extends Tool
{
    private const METRICS = [
        'total_value_rm_thousand',
        'cocoa_beans_quantity_ton',
        'cocoa_beans_value_rm_thousand',
        'cocoa_butter_value_rm_thousand',
        'cocoa_powder_value_rm_thousand',
        'chocolate_value_rm_thousand',
    ];

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'metric' => ['nullable', 'string', 'in:'.implode(',', self::METRICS)],
        ], [
            'metric.in' => 'metric must be one of: '.implode(', ', self::METRICS),
        ]);

        $query = CocoaExport::query()->orderBy('year');

        if (isset($validated['year_from'])) {
            $query->where('year', '>=', (int) $validated['year_from']);
        }

        if (isset($validated['year_to'])) {
            $query->where('year', '<=', (int) $validated['year_to']);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return Response::error('No records found for the requested range.');
        }

        $metric = $validated['metric'] ?? 'total_value_rm_thousand';
        $totals = [];

        foreach (self::METRICS as $field) {
            $totals[$field] = (int) $rows->sum(fn (CocoaExport $r) => (int) ($r->{$field} ?? 0));
        }

        $best = $rows
            ->filter(fn (CocoaExport $r) => is_numeric($r->{$metric}))
            ->sortByDesc(fn (CocoaExport $r) => (int) $r->{$metric})
            ->first();

        $first = $rows->first();
        $last = $rows->last();

        $startYear = (int) $first->year;
        $endYear = (int) $last->year;
        $periods = max(0, $endYear - $startYear);

        $startValue = is_numeric($first->{$metric}) ? (float) $first->{$metric} : null;
        $endValue = is_numeric($last->{$metric}) ? (float) $last->{$metric} : null;

        $cagr = null;

        if ($periods > 0 && $startValue !== null && $endValue !== null && $startValue > 0) {
            $cagr = pow($endValue / $startValue, 1 / $periods) - 1;
        }

        $result = [
            'year_from' => (int) $rows->min('year'),
            'year_to' => (int) $rows->max('year'),
            'row_count' => $rows->count(),
            'metric' => $metric,
            'totals' => $totals,
            'best_year' => $best ? (int) $best->year : null,
            'best_year_value' => $best ? (int) $best->{$metric} : null,
            'start_year' => $startYear,
            'end_year' => $endYear,
            'start_value' => $startValue !== null ? (float) $startValue : null,
            'end_value' => $endValue !== null ? (float) $endValue : null,
            'cagr' => $cagr,
        ];

        return Response::structured($result);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'year_from' => $schema->integer()->description('Optional inclusive starting year.')->nullable(),
            'year_to' => $schema->integer()->description('Optional inclusive ending year.')->nullable(),
            'metric' => $schema->string()->enum(self::METRICS)->description('Metric used for best year and CAGR.')->default('total_value_rm_thousand'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'year_from' => $schema->integer()->required(),
            'year_to' => $schema->integer()->required(),
            'row_count' => $schema->integer()->required(),
            'metric' => $schema->string()->required(),
            'totals' => $schema->object()->required(),
            'best_year' => $schema->integer()->nullable(),
            'best_year_value' => $schema->integer()->nullable(),
            'start_year' => $schema->integer()->required(),
            'end_year' => $schema->integer()->required(),
            'start_value' => $schema->number()->nullable(),
            'end_value' => $schema->number()->nullable(),
            'cagr' => $schema->number()->nullable(),
        ];
    }
}
