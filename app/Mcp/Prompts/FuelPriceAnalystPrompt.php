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

#[Name('fuelprice-analyst')]
#[Title('Fuel Price Analyst (Malaysia)')]
#[Description('A prompt template for analyzing Malaysia weekly retail fuel prices (RON95/RON97/Diesel).')]
class FuelPriceAnalystPrompt extends Prompt
{
    public function arguments(): array
    {
        return [
            new Argument('goal', 'What you want to analyze or produce (e.g., "latest prices", "compare diesel before vs after June 2024", "average RON95 in 2023").', true),
            new Argument('date_start', 'Optional inclusive starting date (YYYY-MM-DD).', false),
            new Argument('date_end', 'Optional inclusive ending date (YYYY-MM-DD).', false),
            new Argument('series_type', 'Optional: "level" or "change_weekly".', false),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:400'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d'],
            'series_type' => ['nullable', 'in:level,change_weekly'],
        ]);

        $goal = $validated['goal'];
        $dateStart = $validated['date_start'] ?? null;
        $dateEnd = $validated['date_end'] ?? null;
        $seriesType = $validated['series_type'] ?? 'level';

        $range = ($dateStart !== null || $dateEnd !== null)
            ? 'Requested range: '.($dateStart ?? '...').' to '.($dateEnd ?? '...').'.'
            : 'No date range specified.';

        return Response::make([
            Response::text('You are analyzing Malaysia weekly retail fuel prices (RON95, RON97, diesel). Use the available tool to fetch the exact rows you need, then provide a concise, data-backed result with units, dates, and clear comparisons.')->asAssistant(),
            Response::text("Goal: {$goal}\nSeries: {$seriesType}\n{$range}\n\nPreferred approach:\n1) Fetch ".'`series_type=level`'." for prices (RM per litre).\n2) If you need week-to-week deltas, fetch ".'`series_type=change_weekly`'.".\n3) Sort by date and use the most recent entries for “latest” questions.\n4) Call out known structural breaks (e.g., diesel subsidies change mid-2024; diesel split into Peninsular vs East Malaysia; RON95 BUDI/SKPS from late-2025) when relevant."),
        ]);
    }
}

