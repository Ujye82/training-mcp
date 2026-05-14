<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('cocoa-export-analyst')]
#[Title('Cocoa Export Analyst')]
#[Description('A prompt template for analyzing cocoa_exports (trends, comparisons, and summaries).')]
class CocoaExportAnalystPrompt extends Prompt
{
    public function arguments(): array
    {
        return [
            new Argument('goal', 'What you want to analyze or produce (e.g., "trend summary", "compare 2014 vs 2024").', true),
            new Argument('year_from', 'Optional inclusive starting year.', false),
            new Argument('year_to', 'Optional inclusive ending year.', false),
            new Argument('metric', 'Optional metric column to focus on (e.g., total_value_rm_thousand).', false),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:400'],
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'metric' => ['nullable', 'string', 'max:80'],
        ]);

        $goal = $validated['goal'];
        $yearFrom = $validated['year_from'] ?? null;
        $yearTo = $validated['year_to'] ?? null;
        $metric = $validated['metric'] ?? null;

        $range = ($yearFrom !== null || $yearTo !== null)
            ? 'Requested range: '.($yearFrom ?? '...').' to '.($yearTo ?? '...').'.'
            : 'No year range specified.';

        $focus = $metric !== null ? "Focus metric: {$metric}." : 'No specific metric provided.';

        return Response::make([
            Response::text('You are analyzing the cocoa_exports dataset in a Laravel app. Use the available tools/resources to fetch the exact numbers you need, then provide a concise, data-backed result with units and clear comparisons.')->asAssistant(),
            Response::text("Goal: {$goal}\n{$range}\n{$focus}\n\nPreferred approach:\n1) List available years.\n2) Pull required rows (by year or range).\n3) Summarize with totals/changes/CAGR where relevant.\n4) Call out missing values explicitly.\n\nUnits:\n- *_quantity_ton = tons\n- *_value_rm_thousand = RM'000\n- *_fob_rm_per_ton = RM/ton"),
        ]);
    }
}

